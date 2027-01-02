<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Campaign;
use App\Model\Character;
use App\Model\DiceRoll;
use App\Model\DmNote;
use App\Model\GuestSession;
use App\Repository\CampaignRepository;
use App\Repository\CharacterRepository;
use App\Repository\DiceRollRepository;
use App\Repository\DmNoteRepository;
use App\Repository\GuestSessionRepository;
use App\Repository\UserRepository;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;

final class GameTableController extends AppController
{
    private const RECENT_ROLLS_LIMIT = 50;
    private const MAX_ROLLER_NAME_LENGTH = 120;

    private CampaignRepository $campaignRepository;
    private DiceRollRepository $diceRollRepository;
    private DmNoteRepository $dmNoteRepository;

    public function __construct(
        ?CampaignRepository $campaignRepository = null,
        ?DiceRollRepository $diceRollRepository = null,
        ?DmNoteRepository $dmNoteRepository = null,
        ?CharacterRepository $characterRepository = null,
        ?UserRepository $userRepository = null,
        ?GuestSessionRepository $guestSessionRepository = null,
    ) {
        parent::__construct($characterRepository ?? new CharacterRepository(), $userRepository, null, $guestSessionRepository);
        $this->campaignRepository = $campaignRepository ?? new CampaignRepository();
        $this->diceRollRepository = $diceRollRepository ?? new DiceRollRepository();
        $this->dmNoteRepository = $dmNoteRepository ?? new DmNoteRepository();
    }

    public function tableState(int $id): void
    {
        $this->requireAuthenticated(true);

        $campaign = $this->findAuthorizedCampaign($id, false);
        if ($campaign === null) {
            return;
        }

        $isGuest = $this->getUserRole() === 'guest';
        $guestCharacterId = $isGuest ? $this->resolveGuestCharacterId($id) : null;

        $characters = $this->getCharacterRepository()->findByCampaignId($id);
        $players = array_map(
            function (Character $player) use ($isGuest, $guestCharacterId): array {
                $numericId = $player->id();
                $isOwnCharacter = $isGuest && $guestCharacterId !== null && $numericId === $guestCharacterId;
                $avatarPath = trim((string) ($player->avatarPath() ?? ''));

                return [
                    'id' => $numericId,
                    'name' => $player->name() !== '' ? $player->name() : $this->t('table.unnamed_adventurer'),
                    'subtitle' => $this->formatPlayerSubtitle($player),
                    'avatar_path' => $avatarPath !== '' ? $avatarPath : null,
                    'defense' => $player->defense(),
                    'hp_current' => $player->hpCurrent(),
                    'hp_max' => max(1, $player->hpMax()),
                    'is_own_character' => $isOwnCharacter,
                    'can_edit' => !$isGuest || $isOwnCharacter,
                ];
            },
            $characters,
        );

        $rolls = $this->diceRollRepository->findRecentByCampaignId($id, self::RECENT_ROLLS_LIMIT);

        $responsePayload = [
            'ok' => true,
            'is_locked' => $campaign->isLocked(),
            'players' => $players,
            'rolls' => array_map(
                static fn (DiceRoll $roll): array => $roll->toApiArray(),
                $rolls,
            ),
        ];

        if (!$isGuest) {
            $now = new DateTimeImmutable();
            $activeGuests = $this->getGuestSessionRepository()->findActiveByCampaignId($id);
            $responsePayload['guests'] = array_map(
                static fn (GuestSession $guest): array => $guest->toApiArray($now),
                $activeGuests,
            );
        }

        $this->jsonResponse($responsePayload);
    }

    public function kickGuest(int $id, int $guestSessionId): void
    {
        $this->requireDm(true);

        if (!$this->verifyCsrfOrFail(true)) {
            return;
        }

        $campaign = $this->findAuthorizedCampaign($id, true);
        if ($campaign === null) {
            return;
        }

        $kicked = $this->getGuestSessionRepository()->markKicked($id, $guestSessionId);
        if ($kicked === null) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('table.error_guest_session_not_found'),
            ], 404);
            return;
        }

        error_log(sprintf(
            '[HexTavern][Lobby] Actor id=%d kicked guest_session id=%d from campaign id=%d',
            $this->getCurrentUserId() ?? 0,
            $kicked->id(),
            $campaign->id(),
        ));

        $now = new DateTimeImmutable();
        $activeGuests = $this->getGuestSessionRepository()->findActiveByCampaignId($id);

        $this->jsonResponse([
            'ok' => true,
            'message' => $this->t('table.guest_kicked_success', ['name' => $kicked->guestName()]),
            'guests' => array_map(
                static fn (GuestSession $guest): array => $guest->toApiArray($now),
                $activeGuests,
            ),
        ]);
    }

    public function toggleLock(int $id): void
    {
        $this->requireDm(true);

        if (!$this->verifyCsrfOrFail(true)) {
            return;
        }

        $campaign = $this->findAuthorizedCampaign($id, true);
        if ($campaign === null) {
            return;
        }

        $rawBody = trim((string) file_get_contents('php://input'));
        $targetLocked = !$campaign->isLocked();

        if ($rawBody !== '') {
            try {
                $payload = json_decode($rawBody, true, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $this->jsonResponse([
                    'ok' => false,
                    'error' => $this->t('table.error_invalid_json'),
                ], 400);
                return;
            }

            if (!is_array($payload)) {
                $this->jsonResponse([
                    'ok' => false,
                    'error' => $this->t('table.error_invalid_json'),
                ], 400);
                return;
            }

            if (array_key_exists('is_locked', $payload)) {
                if (!is_bool($payload['is_locked'])) {
                    $this->jsonResponse([
                        'ok' => false,
                        'error' => $this->t('table.error_is_locked_bool'),
                    ], 422);
                    return;
                }

                $targetLocked = $payload['is_locked'];
            }
        }

        $updated = $this->campaignRepository->setLocked($id, $targetLocked);
        if ($updated === null) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('table.error_campaign_not_found'),
            ], 404);
            return;
        }

        error_log(sprintf(
            '[HexTavern][Lobby] Actor id=%d set campaign id=%d is_locked=%s',
            $this->getCurrentUserId() ?? 0,
            $updated->id(),
            $updated->isLocked() ? 'true' : 'false',
        ));

        $this->jsonResponse([
            'ok' => true,
            'is_locked' => $updated->isLocked(),
            'message' => $this->t($updated->isLocked() ? 'table.lobby_locked_success' : 'table.lobby_unlocked_success'),
        ]);
    }

    public function listRolls(int $id): void
    {
        $this->requireAuthenticated(true);

        $campaign = $this->findAuthorizedCampaign($id, false);
        if ($campaign === null) {
            return;
        }

        $rolls = $this->diceRollRepository->findRecentByCampaignId($id, self::RECENT_ROLLS_LIMIT);

        $this->jsonResponse([
            'ok' => true,
            'rolls' => array_map(
                static fn (DiceRoll $roll): array => $roll->toApiArray(),
                $rolls,
            ),
        ]);
    }

    public function storeRoll(int $id): void
    {
        $this->requireAuthenticated(true);

        if (!$this->verifyCsrfOrFail(true)) {
            return;
        }

        $campaign = $this->findAuthorizedCampaign($id, false);
        if ($campaign === null) {
            return;
        }

        $payload = $this->decodeJsonBody();
        if ($payload === null) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('table.error_invalid_json'),
            ], 400);
            return;
        }

        try {
            $diceCounts = $this->parseDiceCounts($payload['dice'] ?? null);
            $modifier = $this->parseModifier($payload['modifier'] ?? 0);
            $rolled = DiceRoll::roll($diceCounts, $modifier);
        } catch (InvalidArgumentException $exception) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $exception->getMessage(),
            ], 422);
            return;
        }

        $created = $this->diceRollRepository->create(
            campaignId: $id,
            rollerName: $this->resolveRollerName($campaign),
            formula: $rolled['formula'],
            groups: $rolled['groups'],
            modifier: $rolled['modifier'],
            total: $rolled['total'],
        );

        $this->jsonResponse([
            'ok' => true,
            'roll' => $created->toApiArray(),
        ], 201);
    }

    public function clearRolls(int $id): void
    {
        $this->requireDm(true);

        if (!$this->verifyCsrfOrFail(true)) {
            return;
        }

        $campaign = $this->findAuthorizedCampaign($id, true);
        if ($campaign === null) {
            return;
        }

        $this->diceRollRepository->deleteByCampaignId($id);

        $this->noContent();
    }

    public function listNotes(int $id): void
    {
        $this->requireDm(true);

        $campaign = $this->findAuthorizedCampaign($id, true);
        if ($campaign === null) {
            return;
        }

        $storedNotes = $this->dmNoteRepository->findByCampaignId($id);
        $notes = [];
        $updatedAt = [];

        foreach (DmNote::ALLOWED_TABS as $tabKey) {
            $note = $storedNotes[$tabKey] ?? null;
            $notes[$tabKey] = $note !== null ? $note->content() : '';
            $updatedAt[$tabKey] = $note !== null ? $note->updatedAt()->format(DATE_ATOM) : null;
        }

        $this->jsonResponse([
            'ok' => true,
            'notes' => $notes,
            'updated_at' => $updatedAt,
        ]);
    }

    public function saveNote(int $id): void
    {
        $this->requireDm(true);

        if (!$this->verifyCsrfOrFail(true)) {
            return;
        }

        $campaign = $this->findAuthorizedCampaign($id, true);
        if ($campaign === null) {
            return;
        }

        $payload = $this->decodeJsonBody();
        if ($payload === null) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('table.error_invalid_json'),
            ], 400);
            return;
        }

        $tab = is_string($payload['tab'] ?? null) ? trim($payload['tab']) : '';
        if (!DmNote::isValidTabKey($tab)) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('table.error_invalid_note_tab'),
            ], 422);
            return;
        }

        if (!array_key_exists('content', $payload) || !is_string($payload['content'])) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('table.error_note_content_type'),
            ], 422);
            return;
        }

        $content = str_replace(["\r\n", "\r"], "\n", $payload['content']);
        if (mb_strlen($content) > DmNote::MAX_CONTENT_LENGTH) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('table.error_note_content_max', ['max' => DmNote::MAX_CONTENT_LENGTH]),
            ], 422);
            return;
        }

        $saved = $this->dmNoteRepository->upsert($id, $tab, $content);

        $this->jsonResponse([
            'ok' => true,
            'note' => [
                'tab' => $saved->tabKey(),
                'content' => $saved->content(),
                'updated_at' => $saved->updatedAt()->format(DATE_ATOM),
                'updated_time' => $saved->updatedAt()->format('H:i'),
            ],
        ]);
    }

    private function findAuthorizedCampaign(int $campaignId, bool $dmOnly): ?Campaign
    {
        $isGuest = $this->getUserRole() === 'guest';
        if ($dmOnly && $isGuest) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('errors.dm_only_json'),
            ], 403);
            return null;
        }

        if ($isGuest && $campaignId !== $this->getGuestCampaignId()) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('errors.dm_only_json'),
            ], 403);
            return null;
        }

        $campaign = $this->campaignRepository->findByIdWithDm($campaignId);
        if ($campaign === null) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('table.error_campaign_not_found'),
            ], 404);
            return null;
        }

        if (!$isGuest && !$this->canManageCampaign($campaign)) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('errors.dm_only_json'),
            ], 403);
            return null;
        }

        return $campaign;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJsonBody(): ?array
    {
        $rawBody = (string) file_get_contents('php://input');
        if (trim($rawBody) === '') {
            return null;
        }

        try {
            $decoded = json_decode($rawBody, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    private function resolveRollerName(Campaign $campaign): string
    {
        $this->ensureSession();
        $sessionName = trim((string) ($_SESSION['user']['name'] ?? ''));

        if ($this->getUserRole() === 'guest') {
            $name = $sessionName !== '' ? $sessionName : $this->t('common.adventurer');
        } else {
            $baseName = $sessionName !== ''
                ? $sessionName
                : ($campaign->dmDisplayName() !== '' ? $campaign->dmDisplayName() : $this->t('common.dungeon_master'));
            $name = $baseName . $this->t('table.dm_roller_suffix');
        }

        return mb_substr($name, 0, self::MAX_ROLLER_NAME_LENGTH);
    }

    /**
     * @return array<int, int>
     */
    private function parseDiceCounts(mixed $rawDice): array
    {
        if (!is_array($rawDice)) {
            throw new InvalidArgumentException($this->t('table.error_select_die'));
        }

        $counts = [];
        $hasPositiveCount = false;
        foreach ($rawDice as $key => $value) {
            $normalizedKey = trim((string) $key);
            if (!preg_match('/^d?(\d+)$/i', $normalizedKey, $matches)) {
                throw new InvalidArgumentException($this->t('table.error_unsupported_die'));
            }

            if (is_int($value)) {
                $qty = $value;
            } elseif (is_string($value) && preg_match('/^\d+$/', trim($value)) === 1) {
                $qty = (int) trim($value);
            } else {
                throw new InvalidArgumentException($this->t('table.error_die_qty_integer'));
            }

            $sides = (int) $matches[1];
            if (!in_array($sides, DiceRoll::ALLOWED_SIDES, true)) {
                throw new InvalidArgumentException($this->t('table.error_unsupported_die'));
            }

            if ($qty < 0 || $qty > DiceRoll::MAX_DICE_PER_TYPE) {
                throw new InvalidArgumentException($this->t('table.error_die_qty_range', ['max' => DiceRoll::MAX_DICE_PER_TYPE]));
            }

            if ($qty > 0) {
                $hasPositiveCount = true;
            }

            $counts[$sides] = $qty;
        }

        if (!$hasPositiveCount) {
            throw new InvalidArgumentException($this->t('table.error_select_die'));
        }

        return $counts;
    }

    private function parseModifier(mixed $rawModifier): int
    {
        if ($rawModifier === null || $rawModifier === '') {
            return 0;
        }

        if (is_int($rawModifier)) {
            $modifier = $rawModifier;
        } elseif (is_string($rawModifier) && preg_match('/^-?\d+$/', trim($rawModifier)) === 1) {
            $modifier = (int) trim($rawModifier);
        } else {
            throw new InvalidArgumentException($this->t('table.error_modifier_integer'));
        }

        if ($modifier < DiceRoll::MIN_MODIFIER || $modifier > DiceRoll::MAX_MODIFIER) {
            throw new InvalidArgumentException($this->t('table.error_modifier_range', [
                'min' => DiceRoll::MIN_MODIFIER,
                'max' => DiceRoll::MAX_MODIFIER,
            ]));
        }

        return $modifier;
    }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Campaign;
use App\Model\Character;
use App\Model\DiceRoll;
use App\Repository\CampaignRepository;
use App\Repository\CharacterRepository;
use App\Repository\DiceRollRepository;
use App\Repository\DmNoteRepository;
use DateTimeImmutable;
use PDOException;
use RuntimeException;

final class CampaignController extends AppController
{
    private const MAX_ROOM_CODE_LENGTH = 32;
    private const MIN_GUEST_USERNAME_LENGTH = 2;
    private const MAX_GUEST_USERNAME_LENGTH = 50;

    private CampaignRepository $campaignRepository;
    private DiceRollRepository $diceRollRepository;
    private DmNoteRepository $dmNoteRepository;

    public function __construct(
        ?CampaignRepository $campaignRepository = null,
        ?CharacterRepository $characterRepository = null,
        ?DiceRollRepository $diceRollRepository = null,
        ?DmNoteRepository $dmNoteRepository = null,
    ) {
        parent::__construct($characterRepository ?? new CharacterRepository());
        $this->campaignRepository = $campaignRepository ?? new CampaignRepository();
        $this->diceRollRepository = $diceRollRepository ?? new DiceRollRepository();
        $this->dmNoteRepository = $dmNoteRepository ?? new DmNoteRepository();
    }

    public function index(): void
    {
        $this->requireDm();

        if ($this->isAdmin()) {
            $campaigns = $this->campaignRepository->findAllWithDm();
        } else {
            $userId = $this->getCurrentUserId();
            $campaigns = $userId !== null ? $this->campaignRepository->findAllByDmId($userId) : [];
        }

        $lastPlayedLabels = [];
        foreach ($campaigns as $campaign) {
            $lastPlayedLabels[$campaign->id()] = $this->formatLastPlayed($campaign->lastPlayedAt());
        }

        $this->render('campaigns', [
            'pageTitle' => 'Campaign Manager',
            'campaigns' => $campaigns,
            'lastPlayedLabels' => $lastPlayedLabels,
            'activeCampaignId' => $this->resolveActiveCampaignId($campaigns),
            'flashMessage' => $this->pullFlash('campaign_created'),
        ]);
    }

    public function create(): void
    {
        $this->requireDm();

        $this->render('campaign-create', [
            'pageTitle' => 'Forge New Campaign',
            'activeCampaignId' => $this->getLastDmCampaignId(),
            'errors' => [],
            'old' => [
                'name' => '',
                'description' => '',
            ],
        ]);
    }

    public function store(): void
    {
        $this->requireDm();

        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $errors = [];

        $nameLength = mb_strlen($name);
        if ($nameLength < 2 || $nameLength > 120) {
            $errors[] = 'Campaign name must be between 2 and 120 characters.';
        }

        if (mb_strlen($description) > 2000) {
            $errors[] = 'Campaign description cannot exceed 2000 characters.';
        }

        $userId = $this->getCurrentUserId();
        if ($userId === null) {
            $this->redirect('/login');
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->render('campaign-create', [
                'pageTitle' => 'Forge New Campaign',
                'activeCampaignId' => $this->getLastDmCampaignId(),
                'errors' => $errors,
                'old' => [
                    'name' => $name,
                    'description' => $description,
                ],
            ]);
            return;
        }

        $newCampaignId = null;
        $roomCode = '';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $roomCode = $this->generateUniqueRoomCode();

            try {
                $newCampaignId = $this->campaignRepository->create($userId, $name, $description, $roomCode);
                break;
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23505' && $attempt < 4) {
                    continue;
                }

                throw $exception;
            }
        }

        if ($newCampaignId === null) {
            throw new RuntimeException('Unable to allocate a unique campaign room code.');
        }

        $this->rememberLastDmCampaignId($newCampaignId);
        $this->setFlash(
            'campaign_created',
            sprintf('Campaign "%s" created. Share room code %s with your players.', $name, $roomCode),
        );

        $this->redirect('/campaigns');
    }

    public function show(int $id): void
    {
        $this->requireAuthenticated();

        $isGuest = $this->getUserRole() === 'guest';
        if ($isGuest && $id !== $this->getGuestCampaignId()) {
            $this->redirect('/campaigns/' . $this->getGuestCampaignId());
        }

        $campaign = $this->campaignRepository->findByIdWithDm($id);

        if ($campaign === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'Nie znaleziono kampanii',
            ]);
            return;
        }

        if (!$isGuest && !$this->canManageCampaign($campaign)) {
            $this->renderForbidden('You do not have permission to access this campaign.');
            return;
        }

        $this->rememberLastDmCampaignId($id);

        $guestCharacterId = $isGuest ? $this->resolveGuestCharacterId($id) : null;

        $characterRepository = $this->getCharacterRepository();
        $players = $characterRepository->findByCampaignId($id);
        $playerSubtitles = [];
        foreach ($players as $player) {
            $playerSubtitles[$player->id()] = $this->formatPlayerSubtitle($player);
        }

        $rollLog = array_map(
            static fn (DiceRoll $roll): array => [
                'roller' => $roll->rollerName(),
                'formula' => $roll->formula(),
                'time' => $roll->formattedTime(),
                'groups' => $roll->groups(),
                'modifier' => $roll->formattedModifier(),
                'total' => $roll->total(),
            ],
            $this->diceRollRepository->findRecentByCampaignId($id, 50),
        );

        $dmNotes = $isGuest ? [] : $this->dmNoteRepository->findContentMapByCampaignId($id);

        $this->render('game_room', [
            'pageTitle' => 'Table Session',
            'campaignId' => $id,
            'campaign' => $campaign,
            'lastPlayedLabel' => $this->formatLastPlayed($campaign->lastPlayedAt()),
            'players' => $players,
            'playerSubtitles' => $playerSubtitles,
            'guestCharacterId' => $guestCharacterId,
            'diceTypes' => $this->getDiceTypes(),
            'rollLog' => $rollLog,
            'dmNotes' => $dmNotes,
        ]);
    }

    public function join(): void
    {
        $this->redirectIfAuthenticated();

        $this->render('join', [
            'pageTitle' => 'Dołączanie do rozgrywki',
        ]);
    }

    public function joinPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();

        $roomCode = trim((string) ($_POST['room_code'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $errors = [];

        if ($roomCode === '') {
            $errors[] = 'Please enter a room code.';
        } elseif (mb_strlen($roomCode) > self::MAX_ROOM_CODE_LENGTH) {
            $errors[] = 'Room code cannot exceed 32 characters.';
        }

        $usernameLength = mb_strlen($username);
        if ($username === '') {
            $errors[] = 'Please enter a username.';
        } elseif ($usernameLength < self::MIN_GUEST_USERNAME_LENGTH || $usernameLength > self::MAX_GUEST_USERNAME_LENGTH) {
            $errors[] = 'Username must be between 2 and 50 characters.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->render('join', [
                'pageTitle' => 'Dołączanie do rozgrywki',
                'errors' => $errors,
                'old' => [
                    'room_code' => $roomCode,
                    'username' => $username,
                ],
            ]);
            return;
        }

        $campaign = $this->campaignRepository->findByRoomCode($roomCode);
        if ($campaign === null) {
            http_response_code(422);
            $this->render('join', [
                'pageTitle' => 'Dołączanie do rozgrywki',
                'errors' => ['No campaign found for this room code.'],
                'old' => [
                    'room_code' => $roomCode,
                    'username' => $username,
                ],
            ]);
            return;
        }

        $this->ensureSession();
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'name' => $username,
            'role' => 'guest',
            'room_code' => $campaign->roomCode(),
            'campaign_id' => $campaign->id(),
        ];

        $this->resolveGuestCharacterId($campaign->id());

        $this->redirect('/campaigns/' . $campaign->id());
    }

    private function generateUniqueRoomCode(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }

            $code = 'HEX-' . $suffix;
            if (!$this->campaignRepository->roomCodeExists($code)) {
                return $code;
            }
        }

        throw new RuntimeException('Could not generate a unique room code.');
    }

    /**
     * @param list<Campaign> $campaigns
     */
    private function resolveActiveCampaignId(array $campaigns): ?int
    {
        if ($campaigns === []) {
            return null;
        }

        $campaignIds = array_map(
            static fn (Campaign $campaign): int => $campaign->id(),
            $campaigns,
        );

        $lastCampaignId = $this->getLastDmCampaignId();
        if ($lastCampaignId !== null && in_array($lastCampaignId, $campaignIds, true)) {
            return $lastCampaignId;
        }

        return $campaignIds[0];
    }

    private function formatLastPlayed(?DateTimeImmutable $timestamp): string
    {
        if ($timestamp === null) {
            return 'Not played yet';
        }

        return $timestamp->format('d M Y');
    }

    private function formatPlayerSubtitle(Character $character): string
    {
        $primaryLabel = $character->primaryPath() !== ''
            ? $character->primaryPath()
            : trim($character->ancestry());

        $label = $primaryLabel !== '' ? $primaryLabel : 'Adventurer';

        return $label . ' Lvl ' . $character->level();
    }

    private function getDiceTypes(): array
    {
        return [
            ['key' => 'd4', 'label' => 'D4', 'sides' => 4, 'qty' => 0],
            ['key' => 'd6', 'label' => 'D6', 'sides' => 6, 'qty' => 0],
            ['key' => 'd8', 'label' => 'D8', 'sides' => 8, 'qty' => 0],
            ['key' => 'd10', 'label' => 'D10', 'sides' => 10, 'qty' => 0],
            ['key' => 'd12', 'label' => 'D12', 'sides' => 12, 'qty' => 0],
            ['key' => 'd20', 'label' => 'D20', 'sides' => 20, 'qty' => 1],
            ['key' => 'd100', 'label' => 'D100', 'sides' => 100, 'qty' => 0],
        ];
    }
}
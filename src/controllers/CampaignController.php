<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Campaign;
use App\Model\Character;
use App\Repository\CampaignRepository;
use App\Repository\CharacterRepository;
use DateTimeImmutable;

final class CampaignController extends AppController
{
    public function index(): void
    {
        $this->requireDm();

        $campaignRepository = new CampaignRepository();
        if ($this->isAdmin()) {
            $campaigns = $campaignRepository->findAllWithDm();
        } else {
            $userId = $this->getCurrentUserId();
            $campaigns = $userId !== null ? $campaignRepository->findAllByDmId($userId) : [];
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
        ]);
    }

    public function show(int $id): void
    {
        $this->requireAuthenticated();

        $isGuest = $this->getUserRole() === 'guest';
        if ($isGuest && $id !== $this->getGuestCampaignId()) {
            $this->redirect('/campaigns/' . $this->getGuestCampaignId());
        }

        $campaignRepository = new CampaignRepository();
        $campaign = $campaignRepository->findByIdWithDm($id);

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

        $characterRepository = new CharacterRepository();
        $players = $characterRepository->findByCampaignId($id);
        $playerSubtitles = [];
        foreach ($players as $player) {
            $playerSubtitles[$player->id()] = $this->formatPlayerSubtitle($player);
        }

        $this->render('game_room', [
            'pageTitle' => 'Table Session',
            'campaignId' => $id,
            'campaign' => $campaign,
            'lastPlayedLabel' => $this->formatLastPlayed($campaign->lastPlayedAt()),
            'players' => $players,
            'playerSubtitles' => $playerSubtitles,
            'guestCharacterId' => $guestCharacterId,
            'diceTypes' => $this->getDiceTypes(),
            'rollLog' => $this->getPlaceholderRollLog(),
            'dmNotes' => $isGuest ? [] : $this->getDefaultDmNotes(),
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
        }

        if ($username === '') {
            $errors[] = 'Please enter a username.';
        }

        if ($errors !== []) {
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

        $campaignId = 1;

        $this->ensureSession();
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'name' => $username,
            'role' => 'guest',
            'room_code' => $roomCode,
            'campaign_id' => $campaignId,
        ];

        $this->resolveGuestCharacterId($campaignId);

        $this->redirect('/campaigns/' . $campaignId);
    }

    private function canManageCampaign(Campaign $campaign): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $userId = $this->getCurrentUserId();

        return $userId !== null && $campaign->isOwnedBy($userId);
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

        return $timestamp->format('d M Y, H:i');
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

    /**
     * Tymczasowe wpisy logu rzutów kośćmi do czasu podpięcia zapisu w bazie danych.
     */
    private function getPlaceholderRollLog(): array
    {
        return [
            [
                'roller' => 'Brokk (Barbarian)',
                'formula' => '1d20 + 2d6 + 3',
                'time' => '20:17',
                'groups' => [
                    ['type' => 'D20', 'values' => [15], 'summary' => '1d20: 15'],
                    ['type' => 'D6', 'values' => [4, 6], 'summary' => '2d6: 10'],
                ],
                'modifier' => '+ 3',
                'total' => 28,
            ],
            [
                'roller' => 'Lyra Nightshade (Rogue)',
                'formula' => '1d20 - 2',
                'time' => '20:15',
                'groups' => [
                    ['type' => 'D20', 'values' => [11], 'summary' => '1d20: 11'],
                ],
                'modifier' => '- 2',
                'total' => 9,
            ],
            [
                'roller' => 'Rosie Proudfoot (Cleric)',
                'formula' => '3d8 + 4',
                'time' => '20:12',
                'groups' => [
                    ['type' => 'D8', 'values' => [5, 7, 3], 'summary' => '3d8: 15'],
                ],
                'modifier' => '+ 4',
                'total' => 19,
            ],
        ];
    }

    /**
     * Domyślne notatki Mistrza Gry podzielone na 4 zakładki tematyczne.
     */
    private function getDefaultDmNotes(): array
    {
        return [
            'story' => "SESSION STORY:\n- Party arrived at the Sunken Citadel gates at dusk\n- Tavern keeper owes a secret debt to the thieves' guild\n- Next lead: flooded archives beneath the bell tower",
            'encounters' => "CELLAR AMBUSH (ROUND 3):\n- Iron door unlocked\n- Secret DC: Perception 14 finds hidden crawlspace\n- Trap: Glyph of Frost on alcove urn\n- Brokk has barbarian rage active (2/3)",
            'loot' => "LOOT & REWARDS:\n- 140 GP in stamped silver ingots\n- Potion of Greater Healing (4d4 + 4)\n- Tarnished Signet Ring (25 GP or quest hook)",
            'notes' => "MISC DM NOTES:\n- Arcana DC 15: identify rune seal on vault door\n- Investigation DC 13: false bottom in alchemist chest\n- Check player passive perception before next corridor",
        ];
    }
}
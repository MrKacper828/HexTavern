<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Character;
use App\Model\CharacterFeature;
use App\Model\CharacterSpell;
use App\Model\CharacterWeapon;
use App\Repository\CampaignRepository;
use App\Repository\CharacterRepository;
use App\Repository\GuestSessionRepository;
use App\Repository\UserRepository;
use App\Service\AvatarUploader;
use RuntimeException;
use Throwable;

final class CharacterController extends AppController
{
    private CampaignRepository $campaignRepository;
    private AvatarUploader $avatarUploader;

    public function __construct(
        ?CampaignRepository $campaignRepository = null,
        ?CharacterRepository $characterRepository = null,
        ?AvatarUploader $avatarUploader = null,
        ?UserRepository $userRepository = null,
        ?GuestSessionRepository $guestSessionRepository = null,
    ) {
        parent::__construct($characterRepository ?? new CharacterRepository(), $userRepository, null, $guestSessionRepository);
        $this->campaignRepository = $campaignRepository ?? new CampaignRepository();
        $this->avatarUploader = $avatarUploader ?? new AvatarUploader();
    }

    public function index(int $id): void
    {
        $this->requireDm();

        $campaign = $this->campaignRepository->findByIdWithDm($id);

        if ($campaign === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('campaigns.not_found_title'),
            ]);
            return;
        }

        if (!$this->canManageCampaign($campaign)) {
            $this->renderForbidden($this->t('characters.forbidden_view'));
            return;
        }

        $this->rememberLastDmCampaignId($id);

        $characterRepository = $this->getCharacterRepository();
        $characters = $characterRepository->findByCampaignId($id);
        $characterSubtitles = [];
        foreach ($characters as $character) {
            $characterSubtitles[$character->id()] = $this->formatCharacterSubtitle($character);
        }

        $this->render('characters', [
            'pageTitle' => $this->t('characters.page_title'),
            'campaignId' => $id,
            'campaign' => $campaign,
            'characters' => $characters,
            'characterSubtitles' => $characterSubtitles,
        ]);
    }

    public function show(int $campaignId, int $characterId): void
    {
        $this->requireAuthenticated();

        $isGuest = $this->getUserRole() === 'guest';
        if ($isGuest) {
            $guestCampaignId = $this->getGuestCampaignId();
            if ($campaignId !== $guestCampaignId) {
                $this->redirect('/campaigns/' . $guestCampaignId);
            }

            $ownCharacterId = $this->resolveGuestCharacterId($campaignId);
            if ($characterId !== $ownCharacterId) {
                $this->redirect('/campaigns/' . $guestCampaignId);
            }
        }

        $campaign = $this->campaignRepository->findByIdWithDm($campaignId);

        if ($campaign === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('campaigns.not_found_title'),
            ]);
            return;
        }

        if (!$isGuest && !$this->canManageCampaign($campaign)) {
            $this->renderForbidden($this->t('character.forbidden_view'));
            return;
        }

        $this->rememberLastDmCampaignId($campaignId);

        $characterRepository = $this->getCharacterRepository();
        $character = $characterRepository->findFullById($campaignId, $characterId);

        if ($character === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('character.not_found_title'),
            ]);
            return;
        }

        $this->render('character', [
            'pageTitle' => $this->t('character.page_title_format', ['name' => $character->name()]),
            'campaignId' => $campaignId,
            'campaign' => $campaign,
            'character' => $character,
            'activeTab' => $this->resolveTab($_GET['tab'] ?? null),
            'flashMessage' => $this->pullFlash('character_saved'),
            'errors' => [],
        ]);
    }

    public function updatePost(int $campaignId, int $characterId): void
    {
        $this->requireAuthenticated();

        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $isGuest = $this->getUserRole() === 'guest';
        if ($isGuest) {
            $guestCampaignId = $this->getGuestCampaignId();
            $ownCharacterId = $this->resolveGuestCharacterId($guestCampaignId);

            if ($campaignId !== $guestCampaignId || $characterId !== $ownCharacterId) {
                $this->renderForbidden($this->t('character.forbidden_edit_own'));
                return;
            }
        }

        $campaign = $this->campaignRepository->findByIdWithDm($campaignId);

        if ($campaign === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('campaigns.not_found_title'),
            ]);
            return;
        }

        if (!$isGuest && !$this->canManageCampaign($campaign)) {
            $this->renderForbidden($this->t('character.forbidden_edit'));
            return;
        }

        $characterRepository = $this->getCharacterRepository();
        $existing = $characterRepository->findFullById($campaignId, $characterId);

        if ($existing === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('character.not_found_title'),
            ]);
            return;
        }

        $activeTab = $this->resolveTab($_POST['active_tab'] ?? null);
        $errors = [];

        $name = $this->extractBoundedString($_POST['name'] ?? '', 120);
        if ($name === '') {
            $errors[] = $this->t('character.error_name_required');
        }

        if ($isGuest) {
            $playerName = $existing->playerName() !== null && trim($existing->playerName()) !== ''
                ? $existing->playerName()
                : null;
        } else {
            $rawPlayerName = $this->extractBoundedString($_POST['player_name'] ?? '', 80);
            $playerName = $rawPlayerName !== '' ? $rawPlayerName : null;
        }

        $data = [
            'player_name' => $playerName,
            'name' => $name,
            'ancestry' => $this->extractBoundedString($_POST['ancestry'] ?? '', 80),
            'size' => $this->extractBoundedString($_POST['size'] ?? '1', 30),
            'age' => $this->extractBoundedString($_POST['age'] ?? '', 40),
            'gender' => $this->extractBoundedString($_POST['gender'] ?? '', 40),
            'build' => $this->extractBoundedString($_POST['build'] ?? '', 80),
            'religion' => $this->extractBoundedString($_POST['religion'] ?? '', 120),
            'languages' => $this->extractTrimmedText($_POST['languages'] ?? ''),
            'appearance' => $this->extractTrimmedText($_POST['appearance'] ?? ''),
            'personality' => $this->extractTrimmedText($_POST['personality'] ?? ''),
            'background' => $this->extractTrimmedText($_POST['background'] ?? ''),
            'quirk' => $this->extractTrimmedText($_POST['quirk'] ?? ''),
            'professions' => $this->extractTrimmedText($_POST['professions'] ?? ''),
            'racial_talents' => $this->extractTrimmedText($_POST['racial_talents'] ?? ''),
            'private_notes' => $this->extractTrimmedText($_POST['private_notes'] ?? ''),
            'level' => $this->parseBoundedInt($_POST['level'] ?? 1, $this->t('character.level_label'), 0, 20, $existing->level(), $errors),
            'strength' => $this->parseBoundedInt($_POST['strength'] ?? 10, $this->t('character.attr_strength'), 1, 30, $existing->strength(), $errors),
            'agility' => $this->parseBoundedInt($_POST['agility'] ?? 10, $this->t('character.attr_agility'), 1, 30, $existing->agility(), $errors),
            'intellect' => $this->parseBoundedInt($_POST['intellect'] ?? 10, $this->t('character.attr_intellect'), 1, 30, $existing->intellect(), $errors),
            'will' => $this->parseBoundedInt($_POST['will'] ?? 10, $this->t('character.attr_will'), 1, 30, $existing->will(), $errors),
            'hp_current' => $this->parseBoundedInt($_POST['hp_current'] ?? 0, $this->t('character.hp_current_label'), 0, 9999, $existing->hpCurrent(), $errors),
            'hp_max' => $this->parseBoundedInt($_POST['hp_max'] ?? 10, $this->t('character.hp_max_label'), 1, 9999, $existing->hpMax(), $errors),
            'healing_rate' => $this->parseBoundedInt($_POST['healing_rate'] ?? 0, $this->t('character.healing_rate_label'), 0, 999, $existing->healingRate(), $errors),
            'defense' => $this->parseBoundedInt($_POST['defense'] ?? 10, $this->t('character.defense_label'), 0, 999, $existing->defense(), $errors),
            'speed' => $this->parseBoundedInt($_POST['speed'] ?? 10, $this->t('character.speed_label'), 0, 999, $existing->speed(), $errors),
            'perception' => $this->parseBoundedInt($_POST['perception'] ?? 10, $this->t('character.perception_label'), 0, 999, $existing->perception(), $errors),
            'power' => $this->parseBoundedInt($_POST['power'] ?? 0, $this->t('character.power_label'), 0, 99, $existing->power(), $errors),
            'insanity' => $this->parseBoundedInt($_POST['insanity'] ?? 0, $this->t('character.insanity_label'), 0, 99, $existing->insanity(), $errors),
            'corruption' => $this->parseBoundedInt($_POST['corruption'] ?? 0, $this->t('character.corruption_label'), 0, 99, $existing->corruption(), $errors),
            'novice_path' => $this->extractBoundedString($_POST['novice_path'] ?? '', 80),
            'novice_training' => $this->extractTrimmedText($_POST['novice_training'] ?? ''),
            'novice_talents' => $this->extractTrimmedText($_POST['novice_talents'] ?? ''),
            'expert_path' => $this->extractBoundedString($_POST['expert_path'] ?? '', 80),
            'expert_goal' => $this->extractTrimmedText($_POST['expert_goal'] ?? ''),
            'expert_story' => $this->extractTrimmedText($_POST['expert_story'] ?? ''),
            'expert_talents' => $this->extractTrimmedText($_POST['expert_talents'] ?? ''),
            'master_path' => $this->extractBoundedString($_POST['master_path'] ?? '', 80),
            'master_quest' => $this->extractTrimmedText($_POST['master_quest'] ?? ''),
            'master_story' => $this->extractTrimmedText($_POST['master_story'] ?? ''),
            'master_talents' => $this->extractTrimmedText($_POST['master_talents'] ?? ''),
            'armor_name' => $this->extractBoundedString($_POST['armor_name'] ?? '', 120),
            'armor_defense' => $this->extractBoundedString($_POST['armor_defense'] ?? '', 40),
            'armor_properties' => $this->extractTrimmedText($_POST['armor_properties'] ?? ''),
            'shield_name' => $this->extractBoundedString($_POST['shield_name'] ?? '', 120),
            'shield_properties' => $this->extractTrimmedText($_POST['shield_properties'] ?? ''),
            'wealth_tier' => $this->extractBoundedString($_POST['wealth_tier'] ?? '', 60),
            'wealth_coins' => $this->extractBoundedString($_POST['wealth_coins'] ?? '', 120),
            'gear' => $this->extractTrimmedText($_POST['gear'] ?? ''),
        ];

        $weapons = $this->extractWeaponsFromPost($_POST);
        $features = $this->extractFeaturesFromPost($_POST);
        $spells = $this->extractSpellsFromPost($_POST);

        $avatarUploader = $this->avatarUploader;
        $removeAvatar = (string) ($_POST['remove_avatar'] ?? '') === '1';
        $hasNewAvatar = $avatarUploader->hasUploadedFile($_FILES, 'avatar');
        $uploadedAvatarPath = null;

        if ($errors === [] && $hasNewAvatar) {
            try {
                $uploadedAvatarPath = $avatarUploader->upload($_FILES['avatar'], $this->currentLocale());
            } catch (RuntimeException $exception) {
                $errors[] = $exception->getMessage();
            }
        }

        if ($errors !== []) {
            http_response_code(422);
            $draftCharacter = $this->buildDraftCharacter(
                $campaignId,
                $characterId,
                $existing,
                $data,
                $weapons,
                $features,
                $spells,
            );

            $this->render('character', [
                'pageTitle' => $this->t('character.page_title_format', ['name' => $name !== '' ? $name : $existing->name()]),
                'campaignId' => $campaignId,
                'campaign' => $campaign,
                'character' => $draftCharacter,
                'activeTab' => $activeTab,
                'flashMessage' => null,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            $characterRepository->updateFull($campaignId, $characterId, $data, $weapons, $features, $spells);

            $oldAvatarPath = $existing->avatarPath();

            if ($uploadedAvatarPath !== null) {
                $characterRepository->updateAvatarPath($campaignId, $characterId, $uploadedAvatarPath);
                $avatarUploader->delete($oldAvatarPath);
            } elseif ($removeAvatar && $oldAvatarPath !== null) {
                $characterRepository->updateAvatarPath($campaignId, $characterId, null);
                $avatarUploader->delete($oldAvatarPath);
            }
        } catch (Throwable $exception) {
            if ($uploadedAvatarPath !== null) {
                $avatarUploader->delete($uploadedAvatarPath);
            }

            throw $exception;
        }

        $this->setFlash('character_saved', $this->t('character.flash_saved'));

        $this->redirect('/campaigns/' . $campaignId . '/characters/' . $characterId . '?tab=' . $activeTab);
    }

    public function store(int $campaignId): void
    {
        $this->requireDm();

        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $campaign = $this->campaignRepository->findByIdWithDm($campaignId);
        if ($campaign === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('campaigns.not_found_title'),
            ]);
            return;
        }

        if (!$this->canManageCampaign($campaign)) {
            $this->renderForbidden($this->t('characters.forbidden_create'));
            return;
        }

        $rawName = trim((string) ($_POST['name'] ?? ''));
        $name = $rawName !== '' ? mb_substr($rawName, 0, 120) : $this->t('character.new_adventurer');

        $characterRepository = $this->getCharacterRepository();
        $newCharacterId = $characterRepository->create($campaignId, [
            'name' => $name,
        ]);

        $this->setFlash('character_saved', $this->t('character.flash_created'));
        $this->redirect('/campaigns/' . $campaignId . '/characters/' . $newCharacterId);
    }

    public function myCharacter(int $campaignId): void
    {
        $this->requireAuthenticated();

        if ($this->getUserRole() !== 'guest') {
            $this->redirect('/campaigns/' . $campaignId . '/characters');
        }

        if ($campaignId !== $this->getGuestCampaignId()) {
            $this->redirect('/campaigns/' . $this->getGuestCampaignId() . '/my-character');
        }

        if ($this->campaignRepository->findByIdWithDm($campaignId) === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('campaigns.not_found_title'),
            ]);
            return;
        }

        $characterId = $this->resolveGuestCharacterId($campaignId);

        $this->redirect('/campaigns/' . $campaignId . '/characters/' . $characterId);
    }

    public function deletePost(int $campaignId, int $characterId): void
    {
        $isJsonRequest = $this->wantsJson();
        $this->requireDm($isJsonRequest);

        if (!$this->verifyCsrfOrFail($isJsonRequest)) {
            return;
        }

        $campaign = $this->campaignRepository->findByIdWithDm($campaignId);
        if ($campaign === null) {
            if ($isJsonRequest) {
                $this->jsonResponse(['ok' => false, 'error' => $this->t('table.error_campaign_not_found')], 404);
                return;
            }

            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('campaigns.not_found_title'),
            ]);
            return;
        }

        if (!$this->canManageCampaign($campaign)) {
            if ($isJsonRequest) {
                $this->jsonResponse(['ok' => false, 'error' => $this->t('errors.dm_only_json')], 403);
                return;
            }

            $this->renderForbidden($this->t('characters.forbidden_delete'));
            return;
        }

        $characterRepository = $this->getCharacterRepository();
        $deleted = $characterRepository->deleteById($campaignId, $characterId);

        if ($deleted === null) {
            if ($isJsonRequest) {
                $this->jsonResponse(['ok' => false, 'error' => $this->t('character.error_not_found')], 404);
                return;
            }

            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->t('character.not_found_title'),
            ]);
            return;
        }

        $deletedAvatarPath = isset($deleted['avatar_path']) && is_string($deleted['avatar_path'])
            ? $deleted['avatar_path']
            : null;
        $this->avatarUploader->delete($deletedAvatarPath);

        if ($isJsonRequest) {
            $this->jsonResponse([
                'ok' => true,
                'deleted_id' => $characterId,
            ]);
            return;
        }

        $this->redirect('/campaigns/' . $campaignId . '/characters');
    }

    public function quickShow(int $campaignId, int $characterId): void
    {
        $this->requireAuthenticated(true);

        $isGuest = $this->getUserRole() === 'guest';
        if ($isGuest && $campaignId !== $this->getGuestCampaignId()) {
            $this->jsonResponse(['ok' => false, 'error' => $this->t('errors.dm_only_json')], 403);
            return;
        }

        $campaign = $this->campaignRepository->findByIdWithDm($campaignId);
        if ($campaign === null) {
            $this->jsonResponse(['ok' => false, 'error' => $this->t('table.error_campaign_not_found')], 404);
            return;
        }

        if (!$isGuest && !$this->canManageCampaign($campaign)) {
            $this->jsonResponse(['ok' => false, 'error' => $this->t('errors.dm_only_json')], 403);
            return;
        }

        $characterRepository = $this->getCharacterRepository();
        $character = $characterRepository->findFullById($campaignId, $characterId);

        if ($character === null) {
            $this->jsonResponse(['ok' => false, 'error' => $this->t('character.error_not_found')], 404);
            return;
        }

        $canEdit = !$isGuest || ($characterId === $this->resolveGuestCharacterId($campaignId));

        $this->jsonResponse([
            'ok' => true,
            'character' => $this->buildQuickPayload($character, $campaignId, $canEdit),
        ]);
    }

    public function quickUpdate(int $campaignId, int $characterId): void
    {
        $this->requireAuthenticated(true);

        if (!$this->verifyCsrfOrFail(true)) {
            return;
        }

        $isGuest = $this->getUserRole() === 'guest';
        if ($isGuest) {
            $guestCampaignId = $this->getGuestCampaignId();
            $ownCharacterId = $this->resolveGuestCharacterId($guestCampaignId);

            if ($campaignId !== $guestCampaignId || $characterId !== $ownCharacterId) {
                $this->jsonResponse(['ok' => false, 'error' => $this->t('character.forbidden_edit_own')], 403);
                return;
            }
        }

        $campaign = $this->campaignRepository->findByIdWithDm($campaignId);
        if ($campaign === null) {
            $this->jsonResponse(['ok' => false, 'error' => $this->t('table.error_campaign_not_found')], 404);
            return;
        }

        if (!$isGuest && !$this->canManageCampaign($campaign)) {
            $this->jsonResponse(['ok' => false, 'error' => $this->t('errors.dm_only_json')], 403);
            return;
        }

        $characterRepository = $this->getCharacterRepository();
        $existing = $characterRepository->findFullById($campaignId, $characterId);

        if ($existing === null) {
            $this->jsonResponse(['ok' => false, 'error' => $this->t('character.error_not_found')], 404);
            return;
        }

        $rawBody = (string) file_get_contents('php://input');
        $payload = $rawBody !== '' ? json_decode($rawBody, true) : $_POST;
        if (!is_array($payload)) {
            $this->jsonResponse(['ok' => false, 'error' => $this->t('character.error_invalid_payload')], 400);
            return;
        }

        $errors = [];
        $hpMax = $this->parseBoundedInt($payload['hp_max'] ?? $existing->hpMax(), $this->t('character.hp_max_label'), 1, 9999, $existing->hpMax(), $errors);
        $hpCurrent = $this->parseBoundedInt($payload['hp_current'] ?? $existing->hpCurrent(), $this->t('character.hp_current_label'), 0, 9999, $existing->hpCurrent(), $errors);
        $defense = $this->parseBoundedInt($payload['defense'] ?? $existing->defense(), $this->t('character.defense_label'), 0, 999, $existing->defense(), $errors);
        $speed = $this->parseBoundedInt($payload['speed'] ?? $existing->speed(), $this->t('character.speed_label'), 0, 999, $existing->speed(), $errors);
        $healingRate = $this->parseBoundedInt($payload['healing_rate'] ?? $existing->healingRate(), $this->t('character.healing_rate_label'), 0, 999, $existing->healingRate(), $errors);
        $insanity = $this->parseBoundedInt($payload['insanity'] ?? $existing->insanity(), $this->t('character.insanity_label'), 0, 99, $existing->insanity(), $errors);
        $corruption = $this->parseBoundedInt($payload['corruption'] ?? $existing->corruption(), $this->t('character.corruption_label'), 0, 99, $existing->corruption(), $errors);

        if ($errors !== []) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $errors[0],
                'errors' => $errors,
            ], 422);
            return;
        }

        $stats = [
            'hp_current' => $hpCurrent,
            'hp_max' => $hpMax,
            'defense' => $defense,
            'speed' => $speed,
            'healing_rate' => $healingRate,
            'insanity' => $insanity,
            'corruption' => $corruption,
        ];

        $featureUses = $this->extractUsesMap($payload['feature_uses'] ?? []);
        $spellUses = $this->extractUsesMap($payload['spell_uses'] ?? []);

        $characterRepository->updateQuickStats($campaignId, $characterId, $stats, $featureUses, $spellUses);
        $updated = $characterRepository->findFullById($campaignId, $characterId);

        if ($updated === null) {
            $this->jsonResponse(['ok' => false, 'error' => $this->t('character.error_not_found')], 404);
            return;
        }

        $this->jsonResponse([
            'ok' => true,
            'message' => $this->t('character.quick_saved'),
            'character' => $this->buildQuickPayload($updated, $campaignId, true),
        ]);
    }

    private function wantsJson(): bool
    {
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));

        return str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest';
    }

    private function buildDraftCharacter(
        int $campaignId,
        int $characterId,
        Character $existing,
        array $data,
        array $weaponsData,
        array $featuresData,
        array $spellsData,
    ): Character {
        $weapons = [];
        foreach ($weaponsData as $index => $weapon) {
            $weapons[] = new CharacterWeapon(
                id: 0,
                characterId: $characterId,
                name: (string) ($weapon['name'] ?? ''),
                grip: (string) ($weapon['grip'] ?? ''),
                damage: (string) ($weapon['damage'] ?? ''),
                attackBonus: (string) ($weapon['attack_bonus'] ?? ''),
                properties: (string) ($weapon['properties'] ?? ''),
                sortOrder: $index + 1,
            );
        }

        $features = [];
        foreach ($featuresData as $index => $feature) {
            $features[] = new CharacterFeature(
                id: 0,
                characterId: $characterId,
                name: (string) ($feature['name'] ?? ''),
                description: (string) ($feature['description'] ?? ''),
                usesCurrent: (int) ($feature['uses_current'] ?? 0),
                usesMax: (int) ($feature['uses_max'] ?? 0),
                sortOrder: $index + 1,
            );
        }

        $spells = [];
        foreach ($spellsData as $index => $spell) {
            $spells[] = new CharacterSpell(
                id: 0,
                characterId: $characterId,
                name: (string) ($spell['name'] ?? ''),
                tradition: (string) ($spell['tradition'] ?? ''),
                spellType: (string) ($spell['spell_type'] ?? ''),
                spellRank: (int) ($spell['spell_rank'] ?? 0),
                usesCurrent: (int) ($spell['uses_current'] ?? 0),
                usesMax: (int) ($spell['uses_max'] ?? 0),
                requirements: (string) ($spell['requirements'] ?? ''),
                targetArea: (string) ($spell['target_area'] ?? ''),
                duration: (string) ($spell['duration'] ?? ''),
                description: (string) ($spell['description'] ?? ''),
                sortOrder: $index + 1,
            );
        }

        return new Character(
            id: $characterId,
            campaignId: $campaignId,
            playerName: $data['player_name'] !== null ? (string) $data['player_name'] : null,
            name: (string) $data['name'],
            avatarPath: $existing->avatarPath(),
            ancestry: (string) $data['ancestry'],
            level: (int) $data['level'],
            size: (string) $data['size'],
            age: (string) $data['age'],
            gender: (string) $data['gender'],
            build: (string) $data['build'],
            religion: (string) $data['religion'],
            languages: (string) $data['languages'],
            appearance: (string) $data['appearance'],
            personality: (string) $data['personality'],
            background: (string) $data['background'],
            quirk: (string) $data['quirk'],
            professions: (string) $data['professions'],
            racialTalents: (string) $data['racial_talents'],
            privateNotes: (string) $data['private_notes'],
            strength: (int) $data['strength'],
            agility: (int) $data['agility'],
            intellect: (int) $data['intellect'],
            will: (int) $data['will'],
            hpCurrent: (int) $data['hp_current'],
            hpMax: (int) $data['hp_max'],
            healingRate: (int) $data['healing_rate'],
            defense: (int) $data['defense'],
            speed: (int) $data['speed'],
            perception: (int) $data['perception'],
            power: (int) $data['power'],
            insanity: (int) $data['insanity'],
            corruption: (int) $data['corruption'],
            novicePath: (string) $data['novice_path'],
            noviceTraining: (string) $data['novice_training'],
            noviceTalents: (string) $data['novice_talents'],
            expertPath: (string) $data['expert_path'],
            expertGoal: (string) $data['expert_goal'],
            expertStory: (string) $data['expert_story'],
            expertTalents: (string) $data['expert_talents'],
            masterPath: (string) $data['master_path'],
            masterQuest: (string) $data['master_quest'],
            masterStory: (string) $data['master_story'],
            masterTalents: (string) $data['master_talents'],
            armorName: (string) $data['armor_name'],
            armorDefense: (string) $data['armor_defense'],
            armorProperties: (string) $data['armor_properties'],
            shieldName: (string) $data['shield_name'],
            shieldProperties: (string) $data['shield_properties'],
            wealthTier: (string) $data['wealth_tier'],
            wealthCoins: (string) $data['wealth_coins'],
            gear: (string) $data['gear'],
            createdAt: $existing->createdAt(),
            updatedAt: $existing->updatedAt(),
            weapons: $weapons,
            features: $features,
            spells: $spells,
        );
    }

    private function formatCharacterSubtitle(Character $character): string
    {
        $primaryPath = $character->primaryPath();

        $parts = [];
        $ancestry = trim($character->ancestry());
        if ($ancestry !== '') {
            $parts[] = $ancestry;
        }
        if ($primaryPath !== '') {
            $parts[] = $primaryPath;
        }
        $parts[] = $this->t('character.level_short', ['level' => $character->level()]);

        return implode(' · ', $parts);
    }

    private function buildQuickPayload(Character $character, int $campaignId, bool $canEdit): array
    {
        $primaryPath = $character->primaryPath();

        $rawWeapons = $character->weapons();
        $visibleWeapons = [];
        foreach ($rawWeapons as $weapon) {
            $weaponName = trim($weapon->name());
            if ($weaponName !== '') {
                $visibleWeapons[] = $weaponName;
            }
        }

        $rawAvatarPath = trim((string) ($character->avatarPath() ?? ''));

        $payload = [
            'id' => $character->id(),
            'campaign_id' => $campaignId,
            'can_edit' => $canEdit,
            'name' => $character->name() !== '' ? $character->name() : $this->t('table.unnamed_adventurer'),
            'avatar_path' => $rawAvatarPath !== '' ? $rawAvatarPath : null,
            'ancestry' => $character->ancestry(),
            'level' => $character->level(),
            'primary_path' => $primaryPath,
            'subtitle' => $this->formatCharacterSubtitle($character),
            'size' => $character->size(),
            'hp_current' => $character->hpCurrent(),
            'hp_max' => max(1, $character->hpMax()),
            'defense' => $character->defense(),
            'speed' => $character->speed(),
            'appearance' => $character->appearance(),
            'languages' => $character->languages(),
            'armor_name' => $character->armorName(),
            'shield_name' => $character->shieldName(),
            'visible_weapons' => $visibleWeapons,
        ];

        if (!$canEdit) {
            return $payload;
        }

        $attributeDefs = [
            ['label' => $this->t('character.attr_strength'), 'short' => $this->t('character.attr_strength_short'), 'score' => $character->strength(), 'key' => 'strength'],
            ['label' => $this->t('character.attr_agility'), 'short' => $this->t('character.attr_agility_short'), 'score' => $character->agility(), 'key' => 'agility'],
            ['label' => $this->t('character.attr_intellect'), 'short' => $this->t('character.attr_intellect_short'), 'score' => $character->intellect(), 'key' => 'intellect'],
            ['label' => $this->t('character.attr_will'), 'short' => $this->t('character.attr_will_short'), 'score' => $character->will(), 'key' => 'will'],
        ];

        $attributes = [];
        foreach ($attributeDefs as $attr) {
            $score = $attr['score'];
            $mod = $character->attributeModifierValue($score);
            $attributes[] = [
                'key' => $attr['key'],
                'label' => $attr['label'],
                'short' => $attr['short'],
                'score' => $score,
                'modifier' => $mod >= 0 ? '+' . $mod : (string) $mod,
            ];
        }

        $weapons = [];
        foreach ($rawWeapons as $weapon) {
            $weapons[] = [
                'id' => $weapon->id(),
                'name' => $weapon->name(),
                'grip' => $weapon->grip(),
                'damage' => $weapon->damage(),
                'attack_bonus' => $weapon->attackBonus(),
                'properties' => $weapon->properties(),
            ];
        }

        $features = [];
        foreach ($character->features() as $feature) {
            if ($feature->usesMax() <= 0) {
                continue;
            }

            $features[] = [
                'id' => $feature->id(),
                'name' => $feature->name(),
                'description' => $feature->description(),
                'uses_current' => $feature->usesCurrent(),
                'uses_max' => $feature->usesMax(),
            ];
        }

        $spells = [];
        foreach ($character->spells() as $spell) {
            $spells[] = [
                'id' => $spell->id(),
                'name' => $spell->name(),
                'tradition' => $spell->tradition(),
                'spell_type' => $spell->spellType(),
                'spell_rank' => $spell->spellRank(),
                'uses_current' => $spell->usesCurrent(),
                'uses_max' => $spell->usesMax(),
                'target_area' => $spell->targetArea(),
                'duration' => $spell->duration(),
                'description' => $spell->description(),
            ];
        }

        return array_merge($payload, [
            'full_scroll_url' => '/campaigns/' . $campaignId . '/characters/' . $character->id(),
            'healing_rate' => $character->healingRate(),
            'perception' => $character->perception(),
            'power' => $character->power(),
            'insanity' => $character->insanity(),
            'corruption' => $character->corruption(),
            'attributes' => $attributes,
            'weapons' => $weapons,
            'features' => $features,
            'spells' => $spells,
        ]);
    }

    private function extractUsesMap(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $uses = [];
        foreach ($raw as $id => $value) {
            $numericId = (int) $id;
            if ($numericId <= 0 || !is_numeric($value)) {
                continue;
            }

            $uses[$numericId] = max(0, min(999, (int) $value));
        }

        return $uses;
    }

    private function resolveTab(mixed $tab): string
    {
        $candidate = is_string($tab) ? trim($tab) : '';
        $allowed = ['stats', 'paths', 'combat', 'spells', 'bio'];

        return in_array($candidate, $allowed, true) ? $candidate : 'stats';
    }

    private function extractBoundedString(mixed $value, int $maxLength): string
    {
        $trimmed = trim((string) $value);

        return $trimmed === '' ? '' : mb_substr($trimmed, 0, $maxLength);
    }

    private function extractTrimmedText(mixed $value): string
    {
        return trim((string) $value);
    }

    private function parseBoundedInt(
        mixed $raw,
        string $label,
        int $min,
        int $max,
        int $fallback,
        array &$errors,
    ): int {
        $text = trim((string) $raw);
        if ($text === '' || filter_var($text, FILTER_VALIDATE_INT) === false) {
            $errors[] = $this->t('character.error_int_required', [
                'label' => $label,
                'min' => $min,
                'max' => $max,
            ]);

            return max($min, min($max, $fallback));
        }

        $value = (int) $text;
        if ($value < $min || $value > $max) {
            $errors[] = $this->t('character.error_int_range', [
                'label' => $label,
                'min' => $min,
                'max' => $max,
            ]);

            return max($min, min($max, $value));
        }

        return $value;
    }

    private function extractWeaponsFromPost(array $post): array
    {
        $names = is_array($post['weapons_name'] ?? null) ? $post['weapons_name'] : [];
        $grips = is_array($post['weapons_grip'] ?? null) ? $post['weapons_grip'] : [];
        $damages = is_array($post['weapons_damage'] ?? null) ? $post['weapons_damage'] : [];
        $bonuses = is_array($post['weapons_attack_bonus'] ?? null) ? $post['weapons_attack_bonus'] : [];
        $properties = is_array($post['weapons_properties'] ?? null) ? $post['weapons_properties'] : [];

        $weapons = [];
        foreach ($names as $index => $rawName) {
            $name = $this->extractBoundedString($rawName, 120);
            if ($name === '') {
                continue;
            }

            $weapons[] = [
                'name' => $name,
                'grip' => $this->extractBoundedString($grips[$index] ?? '', 60),
                'damage' => $this->extractBoundedString($damages[$index] ?? '', 60),
                'attack_bonus' => $this->extractBoundedString($bonuses[$index] ?? '', 30),
                'properties' => $this->extractTrimmedText($properties[$index] ?? ''),
            ];
        }

        return $weapons;
    }

    private function extractFeaturesFromPost(array $post): array
    {
        $names = is_array($post['features_name'] ?? null) ? $post['features_name'] : [];
        $descriptions = is_array($post['features_description'] ?? null) ? $post['features_description'] : [];
        $usesCurrentList = is_array($post['features_uses_current'] ?? null) ? $post['features_uses_current'] : [];
        $usesMaxList = is_array($post['features_uses_max'] ?? null) ? $post['features_uses_max'] : [];

        $features = [];
        foreach ($names as $index => $rawName) {
            $name = $this->extractBoundedString($rawName, 120);
            if ($name === '') {
                continue;
            }

            $usesMax = max(0, min(999, (int) ($usesMaxList[$index] ?? 0)));
            $usesCurrent = max(0, min($usesMax, (int) ($usesCurrentList[$index] ?? 0)));

            $features[] = [
                'name' => $name,
                'description' => $this->extractTrimmedText($descriptions[$index] ?? ''),
                'uses_current' => $usesCurrent,
                'uses_max' => $usesMax,
            ];
        }

        return $features;
    }

    private function extractSpellsFromPost(array $post): array
    {
        $names = is_array($post['spells_name'] ?? null) ? $post['spells_name'] : [];
        $traditions = is_array($post['spells_tradition'] ?? null) ? $post['spells_tradition'] : [];
        $types = is_array($post['spells_type'] ?? null) ? $post['spells_type'] : [];
        $ranks = is_array($post['spells_rank'] ?? null) ? $post['spells_rank'] : [];
        $usesCurrentList = is_array($post['spells_uses_current'] ?? null) ? $post['spells_uses_current'] : [];
        $usesMaxList = is_array($post['spells_uses_max'] ?? null) ? $post['spells_uses_max'] : [];
        $requirements = is_array($post['spells_requirements'] ?? null) ? $post['spells_requirements'] : [];
        $targets = is_array($post['spells_target_area'] ?? null) ? $post['spells_target_area'] : [];
        $durations = is_array($post['spells_duration'] ?? null) ? $post['spells_duration'] : [];
        $descriptions = is_array($post['spells_description'] ?? null) ? $post['spells_description'] : [];

        $spells = [];
        foreach ($names as $index => $rawName) {
            $name = $this->extractBoundedString($rawName, 120);
            if ($name === '') {
                continue;
            }

            $rank = max(0, min(10, (int) ($ranks[$index] ?? 0)));
            $usesMax = max(0, min(999, (int) ($usesMaxList[$index] ?? 0)));
            $usesCurrent = max(0, min($usesMax, (int) ($usesCurrentList[$index] ?? 0)));

            $spells[] = [
                'name' => $name,
                'tradition' => $this->extractBoundedString($traditions[$index] ?? '', 80),
                'spell_type' => $this->extractBoundedString($types[$index] ?? '', 40),
                'spell_rank' => $rank,
                'uses_current' => $usesCurrent,
                'uses_max' => $usesMax,
                'requirements' => $this->extractTrimmedText($requirements[$index] ?? ''),
                'target_area' => $this->extractBoundedString($targets[$index] ?? '', 120),
                'duration' => $this->extractBoundedString($durations[$index] ?? '', 80),
                'description' => $this->extractTrimmedText($descriptions[$index] ?? ''),
            ];
        }

        return $spells;
    }
}
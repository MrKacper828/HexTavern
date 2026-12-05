<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CampaignRepository;
use App\Repository\CharacterRepository;
use App\Service\AvatarUploader;
use RuntimeException;
use Throwable;

final class CharacterController extends AppController
{
    public function index(int $id): void
    {
        $this->forbidGuest();

        $campaignRepository = new CampaignRepository();
        $campaign = $campaignRepository->findByIdWithDm($id);

        if ($campaign === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'Campaign Not Found',
            ]);
            return;
        }

        $this->rememberLastDmCampaignId($id);

        $characterRepository = new CharacterRepository();
        $characters = array_map(
            fn (array $character): array => array_merge($character, [
                'subtitle' => $this->formatCharacterSubtitle($character),
            ]),
            $characterRepository->findByCampaignId($id),
        );

        $this->render('characters', [
            'pageTitle' => 'Character Scrolls',
            'campaignId' => $id,
            'campaign' => $campaign,
            'characters' => $characters,
        ]);
    }

    public function show(int $campaignId, int $characterId): void
    {
        if ($this->getUserRole() === 'guest') {
            $guestCampaignId = $this->getGuestCampaignId();
            if ($campaignId !== $guestCampaignId) {
                $this->redirect('/campaigns/' . $guestCampaignId);
            }

            $ownCharacterId = $this->resolveGuestCharacterId($campaignId);
            if ($characterId !== $ownCharacterId) {
                $this->redirect('/campaigns/' . $guestCampaignId);
            }
        }

        $campaignRepository = new CampaignRepository();
        $campaign = $campaignRepository->findByIdWithDm($campaignId);

        if ($campaign === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'Campaign Not Found',
            ]);
            return;
        }

        $this->rememberLastDmCampaignId($campaignId);

        $characterRepository = new CharacterRepository();
        $character = $characterRepository->findFullById($campaignId, $characterId);

        if ($character === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'Character Scroll Not Found',
            ]);
            return;
        }

        $this->render('character', [
            'pageTitle' => (string) $character['name'] . ' — Character Scroll',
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
        $isGuest = $this->getUserRole() === 'guest';
        if ($isGuest) {
            $guestCampaignId = $this->getGuestCampaignId();
            $ownCharacterId = $this->resolveGuestCharacterId($guestCampaignId);

            if ($campaignId !== $guestCampaignId || $characterId !== $ownCharacterId) {
                http_response_code(403);
                $this->render('not-found', [
                    'pageTitle' => 'Access Denied',
                ]);
                return;
            }
        }

        $campaignRepository = new CampaignRepository();
        $campaign = $campaignRepository->findByIdWithDm($campaignId);

        if ($campaign === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'Campaign Not Found',
            ]);
            return;
        }

        $characterRepository = new CharacterRepository();
        $existing = $characterRepository->findFullById($campaignId, $characterId);

        if ($existing === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'Character Scroll Not Found',
            ]);
            return;
        }

        $activeTab = $this->resolveTab($_POST['active_tab'] ?? null);
        $errors = [];

        $name = $this->extractBoundedString($_POST['name'] ?? '', 120);
        if ($name === '') {
            $errors[] = 'Character name is required.';
        }

        if ($isGuest) {
            $playerName = isset($existing['player_name']) && trim((string) $existing['player_name']) !== ''
                ? (string) $existing['player_name']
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
            'level' => $this->parseBoundedInt($_POST['level'] ?? 1, 'Level', 0, 20, (int) $existing['level'], $errors),
            'strength' => $this->parseBoundedInt($_POST['strength'] ?? 10, 'Strength', 1, 30, (int) $existing['strength'], $errors),
            'agility' => $this->parseBoundedInt($_POST['agility'] ?? 10, 'Agility', 1, 30, (int) $existing['agility'], $errors),
            'intellect' => $this->parseBoundedInt($_POST['intellect'] ?? 10, 'Intellect', 1, 30, (int) $existing['intellect'], $errors),
            'will' => $this->parseBoundedInt($_POST['will'] ?? 10, 'Will', 1, 30, (int) $existing['will'], $errors),
            'hp_current' => $this->parseBoundedInt($_POST['hp_current'] ?? 0, 'Current HP', 0, 9999, (int) $existing['hp_current'], $errors),
            'hp_max' => $this->parseBoundedInt($_POST['hp_max'] ?? 10, 'Max HP', 1, 9999, (int) $existing['hp_max'], $errors),
            'healing_rate' => $this->parseBoundedInt($_POST['healing_rate'] ?? 0, 'Healing Rate', 0, 999, (int) $existing['healing_rate'], $errors),
            'defense' => $this->parseBoundedInt($_POST['defense'] ?? 10, 'Defense', 0, 999, (int) $existing['defense'], $errors),
            'speed' => $this->parseBoundedInt($_POST['speed'] ?? 10, 'Speed', 0, 999, (int) $existing['speed'], $errors),
            'perception' => $this->parseBoundedInt($_POST['perception'] ?? 10, 'Perception', 0, 999, (int) $existing['perception'], $errors),
            'power' => $this->parseBoundedInt($_POST['power'] ?? 0, 'Power', 0, 99, (int) $existing['power'], $errors),
            'insanity' => $this->parseBoundedInt($_POST['insanity'] ?? 0, 'Insanity', 0, 99, (int) $existing['insanity'], $errors),
            'corruption' => $this->parseBoundedInt($_POST['corruption'] ?? 0, 'Corruption', 0, 99, (int) $existing['corruption'], $errors),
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

        $avatarUploader = new AvatarUploader();
        $removeAvatar = (string) ($_POST['remove_avatar'] ?? '') === '1';
        $hasNewAvatar = $avatarUploader->hasUploadedFile($_FILES, 'avatar');
        $uploadedAvatarPath = null;

        if ($errors === [] && $hasNewAvatar) {
            try {
                $uploadedAvatarPath = $avatarUploader->upload($_FILES['avatar']);
            } catch (RuntimeException $exception) {
                $errors[] = $exception->getMessage();
            }
        }

        if ($errors !== []) {
            http_response_code(422);
            $draftCharacter = array_merge($existing, $data, [
                'id' => $characterId,
                'campaign_id' => $campaignId,
                'avatar_path' => $existing['avatar_path'] ?? null,
                'weapons' => $weapons,
                'features' => $features,
                'spells' => $spells,
            ]);

            $this->render('character', [
                'pageTitle' => ($name !== '' ? $name : (string) $existing['name']) . ' — Character Scroll',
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

            $oldAvatarPath = isset($existing['avatar_path']) && is_string($existing['avatar_path'])
                ? $existing['avatar_path']
                : null;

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

        $this->setFlash('character_saved', 'Character scroll saved.');

        $this->redirect('/campaigns/' . $campaignId . '/characters/' . $characterId . '?tab=' . $activeTab);
    }

    public function store(int $campaignId): void
    {
        $this->forbidGuest();

        $campaignRepository = new CampaignRepository();
        if ($campaignRepository->findByIdWithDm($campaignId) === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'Campaign Not Found',
            ]);
            return;
        }

        $rawName = trim((string) ($_POST['name'] ?? ''));
        $name = $rawName !== '' ? mb_substr($rawName, 0, 120) : 'New Adventurer';

        $characterRepository = new CharacterRepository();
        $newCharacterId = $characterRepository->create($campaignId, [
            'name' => $name,
        ]);

        $this->setFlash('character_saved', 'New character scroll created. Customize it below and save.');
        $this->redirect('/campaigns/' . $campaignId . '/characters/' . $newCharacterId);
    }

    public function myCharacter(int $campaignId): void
    {
        if ($this->getUserRole() !== 'guest') {
            $this->redirect('/campaigns/' . $campaignId . '/characters');
        }

        if ($campaignId !== $this->getGuestCampaignId()) {
            $this->redirect('/campaigns/' . $this->getGuestCampaignId() . '/my-character');
        }

        $campaignRepository = new CampaignRepository();
        if ($campaignRepository->findByIdWithDm($campaignId) === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'Campaign Not Found',
            ]);
            return;
        }

        $characterId = $this->resolveGuestCharacterId($campaignId);

        $this->redirect('/campaigns/' . $campaignId . '/characters/' . $characterId);
    }

    public function deletePost(int $campaignId, int $characterId): void
    {
        $isJsonRequest = $this->wantsJson();

        if ($this->getUserRole() === 'guest') {
            if ($isJsonRequest) {
                $this->jsonResponse(['ok' => false, 'error' => 'Forbidden.'], 403);
                return;
            }

            $this->forbidGuest();
        }

        $campaignRepository = new CampaignRepository();
        if ($campaignRepository->findByIdWithDm($campaignId) === null) {
            if ($isJsonRequest) {
                $this->jsonResponse(['ok' => false, 'error' => 'Campaign not found.'], 404);
                return;
            }

            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'Campaign Not Found',
            ]);
            return;
        }

        $characterRepository = new CharacterRepository();
        $deleted = $characterRepository->deleteById($campaignId, $characterId);

        if ($deleted === null) {
            if ($isJsonRequest) {
                $this->jsonResponse(['ok' => false, 'error' => 'Character scroll not found.'], 404);
                return;
            }

            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'Character Scroll Not Found',
            ]);
            return;
        }

        $deletedAvatarPath = isset($deleted['avatar_path']) && is_string($deleted['avatar_path'])
            ? $deleted['avatar_path']
            : null;
        (new AvatarUploader())->delete($deletedAvatarPath);

        if ($isJsonRequest) {
            $this->jsonResponse([
                'ok' => true,
                'deleted_id' => $characterId,
            ]);
            return;
        }

        $this->redirect('/campaigns/' . $campaignId . '/characters');
    }

    private function wantsJson(): bool
    {
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));

        return str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest';
    }

    private function formatCharacterSubtitle(array $character): string
    {
        $primaryPath = trim((string) (
            $character['master_path']
            ?: ($character['expert_path'] ?: ($character['novice_path'] ?? ''))
        ));

        $parts = [];
        $ancestry = trim((string) ($character['ancestry'] ?? ''));
        if ($ancestry !== '') {
            $parts[] = $ancestry;
        }
        if ($primaryPath !== '') {
            $parts[] = $primaryPath;
        }
        $parts[] = 'Lvl ' . (int) ($character['level'] ?? 1);

        return implode(' · ', $parts);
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
            $errors[] = sprintf('%s must be a whole number between %d and %d.', $label, $min, $max);

            return max($min, min($max, $fallback));
        }

        $value = (int) $text;
        if ($value < $min || $value > $max) {
            $errors[] = sprintf('%s must be between %d and %d.', $label, $min, $max);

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
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CampaignRepository;
use App\Repository\CharacterRepository;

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

    public function show(int $id): void
    {
        $this->render('character', [
            'pageTitle' => 'postać',
            'characterId' => $id,
        ]);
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
        $characterRepository->create($campaignId, [
            'name' => $name,
        ]);

        $this->redirect('/campaigns/' . $campaignId . '/characters');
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
}
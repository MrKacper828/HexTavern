<?php

declare(strict_types=1);

use App\Controller\DefaultController;
use App\Controller\CampaignController;
use App\Controller\SecurityController;
use App\Controller\CharacterController;
use App\Routing;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$routing = new Routing();

$routing->get('/', DefaultController::class, 'index');

$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'loginPost');
$routing->post('/logout', SecurityController::class, 'logoutPost');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'registerPost');
$routing->get('/forgot-password', SecurityController::class, 'forgotPassword');
$routing->post('/forgot-password', SecurityController::class, 'forgotPasswordPost');
$routing->get('/reset-password', SecurityController::class, 'resetPassword');
$routing->post('/reset-password', SecurityController::class, 'resetPasswordPost');

$routing->get('/campaigns', CampaignController::class, 'index');
$routing->get('/campaigns/create', CampaignController::class, 'create');
$routing->post('/campaigns/create', CampaignController::class, 'store');
$routing->get('/campaigns/join', CampaignController::class, 'join');
$routing->post('/campaigns/join', CampaignController::class, 'joinPost');
$routing->get('/campaigns/{id}', CampaignController::class, 'show');

$routing->get('/campaigns/{id}/characters', CharacterController::class, 'index');
$routing->post('/campaigns/{campaignId}/characters', CharacterController::class, 'store');
$routing->get('/campaigns/{campaignId}/my-character', CharacterController::class, 'myCharacter');
$routing->get('/campaigns/{campaignId}/characters/{characterId}/quick', CharacterController::class, 'quickShow');
$routing->post('/campaigns/{campaignId}/characters/{characterId}/quick', CharacterController::class, 'quickUpdate');
$routing->get('/campaigns/{campaignId}/characters/{characterId}', CharacterController::class, 'show');
$routing->post('/campaigns/{campaignId}/characters/{characterId}', CharacterController::class, 'updatePost');
$routing->post('/campaigns/{campaignId}/characters/{characterId}/delete', CharacterController::class, 'deletePost');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    http_response_code(404);
    (new DefaultController())->notFound();
}
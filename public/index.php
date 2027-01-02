<?php

declare(strict_types=1);

use App\Controller\AdminUserController;
use App\Controller\DefaultController;
use App\Controller\CampaignController;
use App\Controller\GameTableController;
use App\Controller\SecurityController;
use App\Controller\CharacterController;
use App\Database;
use App\Repository\CampaignRepository;
use App\Repository\CharacterRepository;
use App\Repository\DiceRollRepository;
use App\Repository\DmNoteRepository;
use App\Repository\GuestSessionRepository;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\PendingRegistrationRepository;
use App\Repository\UserRepository;
use App\Routing;
use App\Service\AvatarUploader;
use App\Service\LoginRateLimiter;
use App\Service\MailService;
use App\Service\Translator;
use App\Service\VerificationCodeService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

set_exception_handler(static function (\Throwable $exception): void {
    error_log(sprintf(
        '[HexTavern] Uncaught %s: %s in %s:%d%s%s',
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        PHP_EOL,
        $exception->getTraceAsString(),
    ));

    $isDebug = in_array(
        strtolower(trim((string) (getenv('APP_DEBUG') ?: 'false'))),
        ['1', 'true', 'yes', 'on'],
        true,
    );

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    $isJsonRequest = str_contains($accept, 'application/json')
        || str_contains($contentType, 'application/json')
        || $requestedWith === 'xmlhttprequest';

    if ($isJsonRequest) {
        $errorLocale = (isset($_SESSION['lang']) && is_string($_SESSION['lang']))
            ? $_SESSION['lang']
            : (isset($_COOKIE[Translator::COOKIE_NAME]) && is_string($_COOKIE[Translator::COOKIE_NAME])
                ? $_COOKIE[Translator::COOKIE_NAME]
                : null);
        $errorTranslator = new Translator($errorLocale);

        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(
            [
                'ok' => false,
                'error' => $isDebug ? $exception->getMessage() : $errorTranslator->trans('errors.server_error_json'),
            ],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
        return;
    }

    try {
        (new DefaultController())->serverError($exception, $isDebug);
    } catch (\Throwable $renderError) {
        error_log(sprintf(
            '[HexTavern] Failed to render 500 view (%s): %s in %s:%d',
            $renderError::class,
            $renderError->getMessage(),
            $renderError->getFile(),
            $renderError->getLine(),
        ));

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo '500 Internal Server Error';
    }
});

$routing = new Routing();

$getConnection = static fn (): \PDO => Database::getInstance()->getConnection();

$routing->registerControllerFactory(
    SecurityController::class,
    static function () use ($getConnection): SecurityController {
        $connection = $getConnection();

        return new SecurityController(
            new UserRepository($connection),
            new LoginRateLimiter(),
            new PendingRegistrationRepository($connection),
            new PasswordResetTokenRepository($connection),
            new VerificationCodeService(),
            new MailService(),
            new GuestSessionRepository($connection),
        );
    },
);

$routing->registerControllerFactory(
    CampaignController::class,
    static function () use ($getConnection): CampaignController {
        $connection = $getConnection();

        return new CampaignController(
            new CampaignRepository($connection),
            new CharacterRepository($connection),
            new DiceRollRepository($connection),
            new DmNoteRepository($connection),
            new UserRepository($connection),
            new GuestSessionRepository($connection),
        );
    },
);

$routing->registerControllerFactory(
    GameTableController::class,
    static function () use ($getConnection): GameTableController {
        $connection = $getConnection();

        return new GameTableController(
            new CampaignRepository($connection),
            new DiceRollRepository($connection),
            new DmNoteRepository($connection),
            new CharacterRepository($connection),
            new UserRepository($connection),
            new GuestSessionRepository($connection),
        );
    },
);

$routing->registerControllerFactory(
    CharacterController::class,
    static function () use ($getConnection): CharacterController {
        $connection = $getConnection();

        return new CharacterController(
            new CampaignRepository($connection),
            new CharacterRepository($connection),
            new AvatarUploader(),
            new UserRepository($connection),
            new GuestSessionRepository($connection),
        );
    },
);

$routing->registerControllerFactory(
    AdminUserController::class,
    static function () use ($getConnection): AdminUserController {
        $connection = $getConnection();

        return new AdminUserController(
            new UserRepository($connection),
            new CharacterRepository($connection),
            new GuestSessionRepository($connection),
        );
    },
);

$routing->get('/', DefaultController::class, 'index');
$routing->post('/locale', DefaultController::class, 'setLocale');

$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'loginPost');
$routing->post('/logout', SecurityController::class, 'logoutPost');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'registerPost');
$routing->get('/verify-email', SecurityController::class, 'verifyEmail');
$routing->post('/verify-email', SecurityController::class, 'verifyEmailPost');
$routing->post('/verify-email/resend', SecurityController::class, 'resendVerificationCodePost');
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
$routing->get('/campaigns/{id}/state', GameTableController::class, 'tableState');
$routing->patch('/campaigns/{id}/lock', GameTableController::class, 'toggleLock');
$routing->post('/campaigns/{id}/guests/{guestSessionId}/kick', GameTableController::class, 'kickGuest');
$routing->get('/campaigns/{id}/rolls', GameTableController::class, 'listRolls');
$routing->post('/campaigns/{id}/rolls', GameTableController::class, 'storeRoll');
$routing->delete('/campaigns/{id}/rolls', GameTableController::class, 'clearRolls');
$routing->get('/campaigns/{id}/notes', GameTableController::class, 'listNotes');
$routing->patch('/campaigns/{id}/notes', GameTableController::class, 'saveNote');

$routing->get('/campaigns/{id}/characters', CharacterController::class, 'index');
$routing->post('/campaigns/{campaignId}/characters', CharacterController::class, 'store');
$routing->get('/campaigns/{campaignId}/my-character', CharacterController::class, 'myCharacter');
$routing->get('/campaigns/{campaignId}/characters/{characterId}/quick', CharacterController::class, 'quickShow');
$routing->post('/campaigns/{campaignId}/characters/{characterId}/quick', CharacterController::class, 'quickUpdate');
$routing->get('/campaigns/{campaignId}/characters/{characterId}', CharacterController::class, 'show');
$routing->post('/campaigns/{campaignId}/characters/{characterId}', CharacterController::class, 'updatePost');
$routing->post('/campaigns/{campaignId}/characters/{characterId}/delete', CharacterController::class, 'deletePost');

$routing->get('/admin/users', AdminUserController::class, 'index');
$routing->get('/api/users', AdminUserController::class, 'listUsers');
$routing->patch('/api/users/{id}/block', AdminUserController::class, 'toggleBlock');
$routing->delete('/api/users/{id}', AdminUserController::class, 'deleteUser');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    http_response_code(404);
    (new DefaultController())->notFound();
}
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Translator;
use Throwable;

final class DefaultController extends AppController
{
    public function index(): void
    {
        $this->render('home', [
            'pageTitle' => $this->t('home.page_title'),
        ]);
    }

    public function setLocale(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $requestedLang = is_string($_POST['lang'] ?? null) ? $_POST['lang'] : null;
        $this->setLocalePreference(Translator::normalizeLocale($requestedLang));

        $redirect = $this->sanitizeRedirectPath(
            is_string($_POST['redirect'] ?? null) ? $_POST['redirect'] : '/',
        );
        $this->redirect($redirect);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => $this->t('errors.not_found_title'),
        ]);
    }

    public function serverError(?Throwable $exception = null, bool $debugMode = false): void
    {
        http_response_code(500);

        $debugDetails = ($debugMode && $exception !== null)
            ? sprintf(
                '%s: %s (%s:%d)',
                $exception::class,
                $exception->getMessage(),
                basename($exception->getFile()),
                $exception->getLine(),
            )
            : null;

        $this->render('server-error', [
            'pageTitle' => $this->t('errors.server_error_title'),
            'debugMode' => $debugMode,
            'debugDetails' => $debugDetails,
        ]);
    }
}
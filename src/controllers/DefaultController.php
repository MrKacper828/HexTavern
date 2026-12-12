<?php

declare(strict_types=1);

namespace App\Controller;

use Throwable;

final class DefaultController extends AppController
{
    public function index(): void
    {
        $this->render('home', [
            'pageTitle' => 'Strona główna',
        ]);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => 'Nie znaleziono strony',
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
            'pageTitle' => 'Server Error',
            'debugMode' => $debugMode,
            'debugDetails' => $debugDetails,
        ]);
    }
}
#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}

use App\Database;
use App\Repository\GuestSessionRepository;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\PendingRegistrationRepository;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$logFile = dirname(__DIR__) . '/var/log/cleanup-expired-tokens.log';

$appendLogLine = static function (string $path, string $line): void {
    $dir = dirname($path);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        fwrite(STDERR, sprintf("Warning: could not create log directory: %s\n", $dir));
        return;
    }

    if (@file_put_contents($path, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
        fwrite(STDERR, sprintf("Warning: could not write to log file: %s\n", $path));
    }
};

$timestamp = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);

try {
    $connection = Database::getInstance()->getConnection();

    $deletedPending = (new PendingRegistrationRepository($connection))->deleteExpired();
    $deletedResetTokens = (new PasswordResetTokenRepository($connection))->deleteExpiredOrUsed();
    $deletedGuestSessions = (new GuestSessionRepository($connection))->deleteExpired();

    $line = sprintf(
        '[%s] Cleanup finished: pending_registrations=%d, password_reset_tokens=%d, guest_sessions=%d',
        $timestamp,
        $deletedPending,
        $deletedResetTokens,
        $deletedGuestSessions,
    );

    fwrite(STDOUT, $line . PHP_EOL);
    $appendLogLine($logFile, $line);
    exit(0);
} catch (Throwable $exception) {
    $safeMessage = preg_replace('/[\r\n\t]+/', ' ', mb_substr($exception->getMessage(), 0, 255)) ?? '';
    $line = sprintf(
        '[%s] Cleanup failed (%s): %s',
        $timestamp,
        $exception::class,
        $safeMessage,
    );

    fwrite(STDERR, $line . PHP_EOL);
    $appendLogLine($logFile, $line);
    exit(1);
}

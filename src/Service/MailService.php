<?php

declare(strict_types=1);

namespace App\Service;

use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

final class MailService
{
    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private string $encryption;
    private string $fromAddress;
    private string $fromName;
    private string $appUrl;
    private int $timeoutSeconds;

    public function __construct(
        ?string $host = null,
        ?int $port = null,
        ?string $username = null,
        ?string $password = null,
        ?string $encryption = null,
        ?string $fromAddress = null,
        ?string $fromName = null,
        ?string $appUrl = null,
        int $timeoutSeconds = 5,
    ) {
        $this->host = trim($host ?? $this->environment('MAIL_HOST', 'mailpit'));
        $this->port = $port ?? $this->parsePort($this->environment('MAIL_PORT', '1025'));
        $this->username = $username ?? $this->environmentRaw('MAIL_USERNAME', '');
        $this->password = $password ?? $this->environmentRaw('MAIL_PASSWORD', '');
        $this->encryption = strtolower(trim($encryption ?? $this->environment('MAIL_ENCRYPTION', 'none')));
        $this->fromAddress = trim($fromAddress ?? $this->environment('MAIL_FROM', 'no-reply@hextavern.local'));
        $this->fromName = trim($fromName ?? $this->environment('MAIL_FROM_NAME', 'HexTavern'));
        $this->appUrl = rtrim(trim($appUrl ?? $this->environment('APP_URL', 'http://localhost:8080')), '/');
        $this->timeoutSeconds = max(1, $timeoutSeconds);
    }

    public function sendRegistrationCode(
        string $toEmail,
        string $username,
        string $code,
        int $ttlMinutes,
    ): bool {
        $safeUsername = $this->escape($username);
        $safeCode = $this->escape($code);
        $safeTtl = max(1, $ttlMinutes);
        $verifyUrl = $this->escape($this->appUrl . '/verify-email');

        $subject = 'HexTavern - Verify your Dungeon Master account';
        $htmlBody = $this->wrapHtml(
            'Verify Your Account',
            sprintf(
                '<p>Hello <strong>%s</strong>,</p>'
                . '<p>Use the 6-digit verification code below to activate your HexTavern Dungeon Master account:</p>'
                . '<p style="font-size:24px;font-weight:bold;letter-spacing:6px;margin:20px 0;">%s</p>'
                . '<p>This code expires in <strong>%d minute%s</strong>.</p>'
                . '<p>Enter it on the verification page: <a href="%s">%s</a></p>'
                . '<p>If you did not request this account, you can safely ignore this email.</p>',
                $safeUsername,
                $safeCode,
                $safeTtl,
                $safeTtl === 1 ? '' : 's',
                $verifyUrl,
                $verifyUrl,
            ),
        );

        $textBody = implode("\n\n", [
            sprintf('Hello %s,', $username),
            sprintf('Your HexTavern verification code is: %s', $code),
            sprintf('This code expires in %d minute%s.', $safeTtl, $safeTtl === 1 ? '' : 's'),
            sprintf('Verify your account at: %s/verify-email', $this->appUrl),
            'If you did not request this account, you can safely ignore this email.',
        ]);

        return $this->send($toEmail, $username, $subject, $htmlBody, $textBody);
    }

    public function sendWelcomeEmail(string $toEmail, string $username): bool
    {
        $safeUsername = $this->escape($username);
        $loginUrl = $this->escape($this->appUrl . '/login');

        $subject = 'Welcome to HexTavern';
        $htmlBody = $this->wrapHtml(
            'Welcome to the Tavern',
            sprintf(
                '<p>Hello <strong>%s</strong>,</p>'
                . '<p>Your Dungeon Master account is now active and ready for your next campaign.</p>'
                . '<p>Sign in anytime at: <a href="%s">%s</a></p>'
                . '<p>May your rolls be high and your adventures unforgettable.</p>',
                $safeUsername,
                $loginUrl,
                $loginUrl,
            ),
        );

        $textBody = implode("\n\n", [
            sprintf('Hello %s,', $username),
            'Your HexTavern Dungeon Master account is now active and ready for your next campaign.',
            sprintf('Sign in anytime at: %s/login', $this->appUrl),
            'May your rolls be high and your adventures unforgettable.',
        ]);

        return $this->send($toEmail, $username, $subject, $htmlBody, $textBody);
    }

    public function sendPasswordResetCode(
        string $toEmail,
        string $username,
        string $code,
        int $ttlMinutes,
    ): bool {
        $safeUsername = $this->escape($username);
        $safeCode = $this->escape($code);
        $safeTtl = max(1, $ttlMinutes);
        $resetUrl = $this->escape($this->appUrl . '/reset-password');

        $subject = 'HexTavern - Password reset code';
        $htmlBody = $this->wrapHtml(
            'Password Reset Code',
            sprintf(
                '<p>Hello <strong>%s</strong>,</p>'
                . '<p>We received a request to reset your HexTavern password. Use the 6-digit code below to set a new password:</p>'
                . '<p style="font-size:24px;font-weight:bold;letter-spacing:6px;margin:20px 0;">%s</p>'
                . '<p>This code expires in <strong>%d minute%s</strong>.</p>'
                . '<p>Continue on the password reset page: <a href="%s">%s</a></p>'
                . '<p>If you did not request a password reset, you can safely ignore this email.</p>',
                $safeUsername,
                $safeCode,
                $safeTtl,
                $safeTtl === 1 ? '' : 's',
                $resetUrl,
                $resetUrl,
            ),
        );

        $textBody = implode("\n\n", [
            sprintf('Hello %s,', $username),
            sprintf('Your HexTavern password reset code is: %s', $code),
            sprintf('This code expires in %d minute%s.', $safeTtl, $safeTtl === 1 ? '' : 's'),
            sprintf('Reset your password at: %s/reset-password', $this->appUrl),
            'If you did not request a password reset, you can safely ignore this email.',
        ]);

        return $this->send($toEmail, $username, $subject, $htmlBody, $textBody);
    }

    private function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody,
    ): bool {
        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->Host = $this->host;
            $mailer->Port = $this->port;
            $mailer->Timeout = $this->timeoutSeconds;
            $mailer->CharSet = PHPMailer::CHARSET_UTF8;

            if ($this->encryption === 'tls' || $this->encryption === 'starttls') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mailer->SMTPAutoTLS = true;
            } elseif ($this->encryption === 'ssl' || $this->encryption === 'smtps') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                $mailer->SMTPAutoTLS = false;
            } else {
                $mailer->SMTPSecure = '';
                $mailer->SMTPAutoTLS = false;
            }

            if ($this->username !== '') {
                $mailer->SMTPAuth = true;
                $mailer->Username = $this->username;
                $mailer->Password = $this->password;
            } else {
                $mailer->SMTPAuth = false;
            }

            $mailer->setFrom($this->fromAddress, $this->fromName);
            $mailer->addAddress($toEmail, $toName);

            $mailer->isHTML(true);
            $mailer->Subject = $subject;
            $mailer->Body = $htmlBody;
            $mailer->AltBody = $textBody;

            $mailer->send();

            return true;
        } catch (Throwable $exception) {
            error_log(sprintf(
                '[HexTavern][Mail] Failed to send "%s" to="%s" via %s:%d: %s',
                $this->sanitizeForLog($subject),
                $this->sanitizeForLog($toEmail),
                $this->sanitizeForLog($this->host),
                $this->port,
                $this->sanitizeForLog($exception->getMessage()),
            ));

            return false;
        }
    }

    private function wrapHtml(string $heading, string $contentHtml): string
    {
        $safeHeading = $this->escape($heading);

        return sprintf(
            '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>%s</title></head>'
            . '<body style="font-family:Georgia,serif;background:#2f1e10;color:#f5ebd6;margin:0;padding:24px;">'
            . '<div style="max-width:520px;margin:0 auto;background:#3e2616;border:1px solid #ff9e2c;border-radius:8px;padding:24px;">'
            . '<h1 style="margin:0 0 16px;font-size:22px;color:#ff9e2c;">%s</h1>'
            . '<div style="font-size:15px;line-height:1.5;color:#f5ebd6;">%s</div>'
            . '<hr style="border:none;border-top:1px solid rgba(255,158,44,0.3);margin:24px 0 12px;">'
            . '<p style="margin:0;font-size:12px;color:rgba(245,235,214,0.7);">HexTavern</p>'
            . '</div></body></html>',
            $safeHeading,
            $safeHeading,
            $contentHtml,
        );
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    private function sanitizeForLog(string $value): string
    {
        return preg_replace('/[\r\n\t]+/', ' ', mb_substr($value, 0, 255)) ?? '';
    }

    private function environment(string $name, string $default): string
    {
        $value = getenv($name);

        return $value === false || trim($value) === '' ? $default : $value;
    }

    private function environmentRaw(string $name, string $default): string
    {
        $value = getenv($name);

        return $value === false ? $default : $value;
    }

    private function parsePort(string $value): int
    {
        $parsed = (int) trim($value);

        return ($parsed > 0 && $parsed <= 65535) ? $parsed : 1025;
    }
}

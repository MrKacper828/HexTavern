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
    private Translator $translator;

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
        ?Translator $translator = null,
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
        $this->translator = $translator ?? new Translator(Translator::DEFAULT_LOCALE);
    }

    public function sendRegistrationCode(
        string $toEmail,
        string $username,
        string $code,
        int $ttlMinutes,
        ?string $locale = null,
    ): bool {
        $translator = $this->translatorFor($locale);
        $safeGreeting = $this->escape($translator->trans('mail.greeting_prefix'));
        $safeUsername = $this->escape($username);
        $safeCode = $this->escape($code);
        $safeTtl = max(1, $ttlMinutes);
        $rawVerifyUrl = $this->appUrl . '/verify-email';
        $verifyUrl = $this->escape($rawVerifyUrl);

        $subject = $translator->trans('mail.registration_subject');
        $heading = $translator->trans('mail.registration_heading');
        $safeIntro = $this->escape($translator->trans('mail.registration_intro'));
        $safeExpiresPrefix = $this->escape($translator->trans('mail.code_expires_prefix'));
        $safeMinutesDuration = $this->escape($translator->choice('mail.minutes_duration', $safeTtl));
        $safeLinkPrompt = $this->escape($translator->trans('mail.registration_link_prompt'));
        $safeIgnore = $this->escape($translator->trans('mail.registration_ignore'));

        $htmlBody = $this->wrapHtml(
            $translator->locale(),
            $heading,
            sprintf(
                '<p>%s <strong>%s</strong>,</p>'
                . '<p>%s</p>'
                . '<p style="font-size:24px;font-weight:bold;letter-spacing:6px;margin:20px 0;">%s</p>'
                . '<p>%s <strong>%s</strong>.</p>'
                . '<p>%s <a href="%s">%s</a></p>'
                . '<p>%s</p>',
                $safeGreeting,
                $safeUsername,
                $safeIntro,
                $safeCode,
                $safeExpiresPrefix,
                $safeMinutesDuration,
                $safeLinkPrompt,
                $verifyUrl,
                $verifyUrl,
                $safeIgnore,
            ),
        );

        $textBody = implode("\n\n", [
            $translator->trans('mail.greeting_prefix') . ' ' . $username . ',',
            $translator->trans('mail.registration_text_code', ['code' => $code]),
            $translator->choice('mail.code_expires_text', $safeTtl),
            $translator->trans('mail.registration_text_link', ['url' => $rawVerifyUrl]),
            $translator->trans('mail.registration_ignore'),
        ]);

        return $this->send($toEmail, $username, $subject, $htmlBody, $textBody);
    }

    public function sendWelcomeEmail(
        string $toEmail,
        string $username,
        ?string $locale = null,
    ): bool {
        $translator = $this->translatorFor($locale);
        $safeGreeting = $this->escape($translator->trans('mail.greeting_prefix'));
        $safeUsername = $this->escape($username);
        $rawLoginUrl = $this->appUrl . '/login';
        $loginUrl = $this->escape($rawLoginUrl);

        $subject = $translator->trans('mail.welcome_subject');
        $heading = $translator->trans('mail.welcome_heading');
        $safeIntro = $this->escape($translator->trans('mail.welcome_intro'));
        $safeLinkPrompt = $this->escape($translator->trans('mail.welcome_link_prompt'));
        $safeClosing = $this->escape($translator->trans('mail.welcome_closing'));

        $htmlBody = $this->wrapHtml(
            $translator->locale(),
            $heading,
            sprintf(
                '<p>%s <strong>%s</strong>,</p>'
                . '<p>%s</p>'
                . '<p>%s <a href="%s">%s</a></p>'
                . '<p>%s</p>',
                $safeGreeting,
                $safeUsername,
                $safeIntro,
                $safeLinkPrompt,
                $loginUrl,
                $loginUrl,
                $safeClosing,
            ),
        );

        $textBody = implode("\n\n", [
            $translator->trans('mail.greeting_prefix') . ' ' . $username . ',',
            $translator->trans('mail.welcome_text_intro'),
            $translator->trans('mail.welcome_text_link', ['url' => $rawLoginUrl]),
            $translator->trans('mail.welcome_closing'),
        ]);

        return $this->send($toEmail, $username, $subject, $htmlBody, $textBody);
    }

    public function sendPasswordResetCode(
        string $toEmail,
        string $username,
        string $code,
        int $ttlMinutes,
        ?string $locale = null,
    ): bool {
        $translator = $this->translatorFor($locale);
        $safeGreeting = $this->escape($translator->trans('mail.greeting_prefix'));
        $safeUsername = $this->escape($username);
        $safeCode = $this->escape($code);
        $safeTtl = max(1, $ttlMinutes);
        $rawResetUrl = $this->appUrl . '/reset-password';
        $resetUrl = $this->escape($rawResetUrl);

        $subject = $translator->trans('mail.reset_subject');
        $heading = $translator->trans('mail.reset_heading');
        $safeIntro = $this->escape($translator->trans('mail.reset_intro'));
        $safeExpiresPrefix = $this->escape($translator->trans('mail.code_expires_prefix'));
        $safeMinutesDuration = $this->escape($translator->choice('mail.minutes_duration', $safeTtl));
        $safeLinkPrompt = $this->escape($translator->trans('mail.reset_link_prompt'));
        $safeIgnore = $this->escape($translator->trans('mail.reset_ignore'));

        $htmlBody = $this->wrapHtml(
            $translator->locale(),
            $heading,
            sprintf(
                '<p>%s <strong>%s</strong>,</p>'
                . '<p>%s</p>'
                . '<p style="font-size:24px;font-weight:bold;letter-spacing:6px;margin:20px 0;">%s</p>'
                . '<p>%s <strong>%s</strong>.</p>'
                . '<p>%s <a href="%s">%s</a></p>'
                . '<p>%s</p>',
                $safeGreeting,
                $safeUsername,
                $safeIntro,
                $safeCode,
                $safeExpiresPrefix,
                $safeMinutesDuration,
                $safeLinkPrompt,
                $resetUrl,
                $resetUrl,
                $safeIgnore,
            ),
        );

        $textBody = implode("\n\n", [
            $translator->trans('mail.greeting_prefix') . ' ' . $username . ',',
            $translator->trans('mail.reset_text_code', ['code' => $code]),
            $translator->choice('mail.code_expires_text', $safeTtl),
            $translator->trans('mail.reset_text_link', ['url' => $rawResetUrl]),
            $translator->trans('mail.reset_ignore'),
        ]);

        return $this->send($toEmail, $username, $subject, $htmlBody, $textBody);
    }

    private function translatorFor(?string $locale): Translator
    {
        if ($locale === null) {
            return $this->translator;
        }

        $normalized = Translator::normalizeLocale($locale);
        if ($normalized === $this->translator->locale()) {
            return $this->translator;
        }

        return new Translator($normalized);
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

    private function wrapHtml(string $locale, string $heading, string $contentHtml): string
    {
        $safeLocale = $this->escape(Translator::normalizeLocale($locale));
        $safeHeading = $this->escape($heading);

        return sprintf(
            '<!DOCTYPE html><html lang="%s"><head><meta charset="UTF-8"><title>%s</title></head>'
            . '<body style="font-family:Georgia,serif;background:#2f1e10;color:#f5ebd6;margin:0;padding:24px;">'
            . '<div style="max-width:520px;margin:0 auto;background:#3e2616;border:1px solid #ff9e2c;border-radius:8px;padding:24px;">'
            . '<h1 style="margin:0 0 16px;font-size:22px;color:#ff9e2c;">%s</h1>'
            . '<div style="font-size:15px;line-height:1.5;color:#f5ebd6;">%s</div>'
            . '<hr style="border:none;border-top:1px solid rgba(255,158,44,0.3);margin:24px 0 12px;">'
            . '<p style="margin:0;font-size:12px;color:rgba(245,235,214,0.7);">HexTavern</p>'
            . '</div></body></html>',
            $safeLocale,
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

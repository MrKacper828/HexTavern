<?php

declare(strict_types=1);

namespace App\Service;

use finfo;
use RuntimeException;

final class AvatarUploader
{
    public const PUBLIC_PREFIX = '/uploads/avatars/';
    public const MAX_FILE_SIZE = 2 * 1024 * 1024;

    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private string $uploadDir;
    private Translator $translator;

    public function __construct(?string $uploadDir = null, ?Translator $translator = null)
    {
        $this->uploadDir = $uploadDir ?? dirname(__DIR__, 2) . '/public/uploads/avatars';
        $this->translator = $translator ?? new Translator(Translator::DEFAULT_LOCALE);
    }

    public function hasUploadedFile(array $files, string $field = 'avatar'): bool
    {
        return isset($files[$field])
            && is_array($files[$field])
            && (int) ($files[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    public function upload(array $file, ?string $locale = null): string
    {
        $translator = $this->translatorFor($locale);
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException($translator->trans('upload.too_large'));
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException($translator->trans('upload.failed'));
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath) || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException($translator->trans('upload.invalid_upload'));
        }

        $size = filesize($tmpPath);
        if (!is_int($size) || $size <= 0 || $size > self::MAX_FILE_SIZE) {
            throw new RuntimeException($translator->trans('upload.size_limit'));
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($tmpPath);
        if (!is_string($mimeType) || !isset(self::ALLOWED_MIME_TYPES[$mimeType])) {
            throw new RuntimeException($translator->trans('upload.invalid_mime'));
        }

        if (@getimagesize($tmpPath) === false) {
            throw new RuntimeException($translator->trans('upload.invalid_image'));
        }

        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0775, true) && !is_dir($this->uploadDir)) {
            throw new RuntimeException($translator->trans('upload.dir_error'));
        }

        $extension = self::ALLOWED_MIME_TYPES[$mimeType];
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $this->uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException($translator->trans('upload.save_failed'));
        }

        return self::PUBLIC_PREFIX . $filename;
    }

    public function delete(?string $publicPath): void
    {
        $trimmed = trim((string) $publicPath);
        if ($trimmed === '' || !str_starts_with($trimmed, self::PUBLIC_PREFIX)) {
            return;
        }

        $filename = basename($trimmed);
        if ($trimmed !== self::PUBLIC_PREFIX . $filename) {
            return;
        }

        if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename) !== 1) {
            return;
        }

        $fullPath = $this->uploadDir . DIRECTORY_SEPARATOR . $filename;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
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
}

<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Service sécurisé de gestion des uploads d'images (validation MIME réel, taille, renommage aléatoire).
 */
class FileUploaderService
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const MAX_SIZE_BYTES = 2 * 1024 * 1024; // 2 Mo

    public function __construct(private readonly string $uploadsDirectory)
    {
    }

    public function upload(UploadedFile $file, string $subDirectory): string
    {
        if (!$file->isValid()) {
            throw new \InvalidArgumentException('Le fichier uploadé est invalide ou corrompu.');
        }

        if ($file->getSize() > self::MAX_SIZE_BYTES) {
            throw new \InvalidArgumentException('La taille du fichier dépasse la limite autorisée de 2 Mo.');
        }

        $mimeType = $file->getMimeType();
        if (!isset(self::ALLOWED_MIMES[$mimeType])) {
            throw new \InvalidArgumentException('Format non autorisé. Seuls JPEG, PNG et WebP sont acceptés.');
        }

        $extension = self::ALLOWED_MIMES[$mimeType];
        $safeFilename = bin2hex(random_bytes(16)) . '.' . $extension;
        $targetDir = $this->getTargetDirectory($subDirectory);

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $file->move($targetDir, $safeFilename);

        return $safeFilename;
    }

    public function remove(?string $filename, string $subDirectory): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        $safeName = basename($filename);
        $fullPath = $this->getTargetDirectory($subDirectory) . DIRECTORY_SEPARATOR . $safeName;

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    private function getTargetDirectory(string $subDirectory): string
    {
        $cleanSubDir = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', $subDirectory) ?? '');

        return rtrim($this->uploadsDirectory, '/\\') . DIRECTORY_SEPARATOR . $cleanSubDir;
    }
}

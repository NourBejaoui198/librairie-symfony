<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class FileUploader
{
    public function __construct(private string $targetDirectory)
    {
    }

    public function upload(UploadedFile $file): string
    {
        // Nom aléatoire + extension déduite du contenu réel (pas du nom envoyé)
        $extension = $file->guessExtension() ?: 'bin';
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

        $file->move($this->targetDirectory, $fileName);

        return $fileName;
    }

    public function remove(?string $fileName): void
    {
        if (!$fileName) {
            return;
        }

        $path = $this->targetDirectory . '/' . $fileName;
        if (is_file($path)) {
            unlink($path);
        }
    }
}
<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploadService
{
    public function __construct(
        private readonly string $targetDirectory,
        private readonly SluggerInterface $slugger
    ) {
    }

    /**
     * @param UploadedFile[] $files
     * @return string[]
     */
    public function uploadMultiple(array $files, string $subdirectory = ''): array
    {
        $uploadedPaths = [];
        $targetPath = $this->targetDirectory . ($subdirectory ? '/' . $subdirectory : '');

        if (!is_dir($targetPath)) {
            mkdir($targetPath, 0755, true);
        }

        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }

            $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $this->slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

            try {
                $file->move($targetPath, $newFilename);
                $relativePath = ($subdirectory ? $subdirectory . '/' : '') . $newFilename;
                $uploadedPaths[] = $relativePath;
            } catch (FileException $e) {
                throw new \RuntimeException('Erreur lors de l\'upload du fichier: ' . $e->getMessage());
            }
        }

        return $uploadedPaths;
    }

    public function upload(UploadedFile $file, string $subdirectory = ''): string
    {
        $results = $this->uploadMultiple([$file], $subdirectory);
        return $results[0] ?? '';
    }

    public function getPublicUrl(string $path): string
    {
        return '/uploads/' . $path;
    }
}


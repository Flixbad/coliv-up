<?php

namespace App\Controller;

use App\Service\FileUploadService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/upload', name: 'api_upload_')]
final class FileUploadController extends AbstractController
{
    public function __construct(
        private readonly FileUploadService $fileUploadService
    ) {
    }

    #[Route('/images', name: 'images', methods: ['POST'])]
    public function uploadImages(Request $request): JsonResponse
    {
        try {
            $this->denyAccessUnlessGranted('ROLE_USER');
        } catch (\Exception $e) {
            return $this->json([
                'message' => 'Accès refusé: ' . $e->getMessage()
            ], JsonResponse::HTTP_FORBIDDEN);
        }

        // Debug: vérifier ce qui est reçu
        $allFiles = $request->files->all();
        $files = $request->files->get('images', []);
        
        // Log pour debug
        file_put_contents(
            __DIR__ . '/../../var/log/upload_debug.log',
            date('Y-m-d H:i:s') . " - Upload attempt\n" .
            "Content-Type: " . $request->headers->get('Content-Type') . "\n" .
            "Method: " . $request->getMethod() . "\n" .
            "All files keys: " . implode(', ', array_keys($allFiles)) . "\n" .
            "Files count: " . (is_array($files) ? count($files) : ($files ? 1 : 0)) . "\n" .
            "Request size: " . $request->server->get('CONTENT_LENGTH', 'unknown') . "\n\n",
            FILE_APPEND
        );

        // Si 'images' est vide mais qu'il y a des fichiers, essayer de les récupérer
        if (empty($files) && !empty($allFiles)) {
            // Prendre le premier tableau de fichiers trouvé
            $files = reset($allFiles);
            if (!is_array($files)) {
                $files = [$files];
            }
        }

        if (empty($files)) {
            $debugInfo = [
                'message' => 'Aucun fichier fourni',
                'available_keys' => array_keys($allFiles),
                'content_type' => $request->headers->get('Content-Type'),
                'content_length' => $request->server->get('CONTENT_LENGTH'),
                'request_method' => $request->getMethod()
            ];
            
            file_put_contents(
                __DIR__ . '/../../var/log/upload_debug.log',
                date('Y-m-d H:i:s') . " - ERROR: No files\n" . json_encode($debugInfo, JSON_PRETTY_PRINT) . "\n\n",
                FILE_APPEND
            );
            
            return $this->json($debugInfo, JsonResponse::HTTP_BAD_REQUEST);
        }

        if (!is_array($files)) {
            $files = [$files];
        }

        // Filtrer les fichiers null ou invalides
        $validFiles = [];
        foreach ($files as $file) {
            if ($file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) {
                $validFiles[] = $file;
            }
        }

        if (empty($validFiles)) {
            error_log('Upload error: No valid files found');
            return $this->json([
                'message' => 'Aucun fichier valide fourni. Vérifiez que les fichiers sont des images valides.'
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Validation des types de fichiers
        foreach ($validFiles as $file) {
            $mimeType = $file->getMimeType();
            if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'])) {
                error_log('Upload error: Invalid mime type: ' . $mimeType);
                return $this->json([
                    'message' => 'Type de fichier non autorisé. Formats acceptés: JPEG, PNG, WebP, GIF',
                    'received_type' => $mimeType
                ], JsonResponse::HTTP_BAD_REQUEST);
            }

            // Validation de la taille (max 5MB par image)
            if ($file->getSize() > 5 * 1024 * 1024) {
                error_log('Upload error: File too large: ' . $file->getSize());
                return $this->json([
                    'message' => 'Fichier trop volumineux. Taille maximum: 5MB par image',
                    'file_size' => $file->getSize()
                ], JsonResponse::HTTP_BAD_REQUEST);
            }
        }

        $files = $validFiles;

        try {
            $uploadedPaths = $this->fileUploadService->uploadMultiple($files, 'properties');
            $baseUrl = $request->getSchemeAndHttpHost();
            $urls = array_map(fn($path) => $baseUrl . $this->fileUploadService->getPublicUrl($path), $uploadedPaths);

            error_log('Upload success: ' . count($urls) . ' files uploaded');
            return $this->json([
                'message' => 'Images uploadées avec succès',
                'urls' => $urls,
                'count' => count($urls)
            ], JsonResponse::HTTP_OK);
        } catch (\Exception $e) {
            error_log('Upload exception: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return $this->json([
                'message' => 'Erreur lors de l\'upload: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/unit-images', name: 'unit_images', methods: ['POST'])]
    public function uploadUnitImages(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $files = $request->files->get('images', []);

        if (empty($files)) {
            return $this->json(['message' => 'Aucun fichier fourni'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (!is_array($files)) {
            $files = [$files];
        }

        // Validation des types de fichiers
        foreach ($files as $file) {
            if (!$file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) {
                continue;
            }

            $mimeType = $file->getMimeType();
            if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'])) {
                return $this->json([
                    'message' => 'Type de fichier non autorisé. Formats acceptés: JPEG, PNG, WebP, GIF'
                ], JsonResponse::HTTP_BAD_REQUEST);
            }

            if ($file->getSize() > 5 * 1024 * 1024) {
                return $this->json([
                    'message' => 'Fichier trop volumineux. Taille maximum: 5MB par image'
                ], JsonResponse::HTTP_BAD_REQUEST);
            }
        }

        try {
            $uploadedPaths = $this->fileUploadService->uploadMultiple($files, 'units');
            $baseUrl = $request->getSchemeAndHttpHost();
            $urls = array_map(fn($path) => $baseUrl . $this->fileUploadService->getPublicUrl($path), $uploadedPaths);

            return $this->json([
                'message' => 'Images uploadées avec succès',
                'urls' => $urls,
                'count' => count($urls)
            ], JsonResponse::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'message' => 'Erreur lors de l\'upload: ' . $e->getMessage()
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/profile-photo', name: 'profile_photo', methods: ['POST'])]
    public function uploadProfilePhoto(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $file = $request->files->get('photo');

        if (!$file) {
            return $this->json(['message' => 'Aucun fichier fourni'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (!$file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) {
            return $this->json(['message' => 'Fichier invalide'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'])) {
            return $this->json([
                'message' => 'Type de fichier non autorisé. Formats acceptés: JPEG, PNG, WebP, GIF'
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            return $this->json([
                'message' => 'Fichier trop volumineux. Taille maximum: 5MB'
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        try {
            $uploadedPath = $this->fileUploadService->upload($file, 'profiles');
            $baseUrl = $request->getSchemeAndHttpHost();
            $url = $baseUrl . $this->fileUploadService->getPublicUrl($uploadedPath);

            return $this->json([
                'message' => 'Photo uploadée avec succès',
                'url' => $url
            ], JsonResponse::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'message' => 'Erreur lors de l\'upload: ' . $e->getMessage()
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}


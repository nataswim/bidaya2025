<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Enregistrement des fichiers de la médiathèque (disque « public », dossier media/)
 */
class MediaUploadService
{
    private const DIRECTORY = 'media';

    public function upload(UploadedFile $file, ?int $categoryId = null, ?string $customName = null, ?string $altText = null): Media
    {
        $fileName = $this->uniqueFileName($file);
        $filePath = self::DIRECTORY . '/' . $fileName;

        Storage::disk('public')->putFileAs(self::DIRECTORY, $file, $fileName);

        return Media::create([
            'name' => $customName ?: $this->displayName($file->getClientOriginalName()),
            'file_name' => $fileName,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'path' => $filePath,
            'size' => $file->getSize(),
            'metadata' => $this->metadata($file, $filePath),
            'alt_text' => $altText,
            'media_category_id' => $categoryId,
        ]);
    }

    /**
     * Nom unique : date + chaîne aléatoire + extension d'origine
     */
    private function uniqueFileName(UploadedFile $file): string
    {
        return now()->format('Y-m-d_H-i-s') . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
    }

    /**
     * Nom d'affichage lisible à partir du nom du fichier envoyé
     */
    private function displayName(string $originalName): string
    {
        $name = pathinfo($originalName, PATHINFO_FILENAME);

        return Str::title(str_replace(['_', '-'], ' ', $name));
    }

    /**
     * Dimensions des images
     */
    private function metadata(UploadedFile $file, string $storedPath): array
    {
        if (!str_starts_with($file->getMimeType(), 'image/')) {
            return [];
        }

        $imageInfo = @getimagesize(Storage::disk('public')->path($storedPath));

        if ($imageInfo === false) {
            return [];
        }

        return [
            'width' => $imageInfo[0],
            'height' => $imageInfo[1],
            'type' => $imageInfo['mime'],
        ];
    }
}

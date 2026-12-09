<?php

namespace App\Services\Storage;

use App\Contracts\ImageStorage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;

/** Guarda las imágenes en el disco "public" (storage/app/public, servido en /storage). */
final class PublicDiskImageStorage implements ImageStorage
{
    public function __construct(private Filesystem $disk)
    {
    }

    public function store(UploadedFile $file, string $folder): string
    {
        return $file->store($folder, ['disk' => 'public']);
    }

    public function delete(?string $path): void
    {
        if ($path) {
            $this->disk->delete($path);
        }
    }

    public function url(?string $path): ?string
    {
        // URL relativa al host actual: funciona igual en local, Docker o detrás de un proxy
        return $path ? asset('storage/' . $path) : null;
    }
}

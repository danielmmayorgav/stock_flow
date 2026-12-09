<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

/** Dónde y cómo se guardan las fotos de productos (disco local, S3, etc.). */
interface ImageStorage
{
    /** Guarda la imagen y devuelve su ruta relativa. */
    public function store(UploadedFile $file, string $folder): string;

    public function delete(?string $path): void;

    public function url(?string $path): ?string;
}

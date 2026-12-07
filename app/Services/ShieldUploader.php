<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

class ShieldUploader
{
    // Redimensiona para caber em 256×256 sem cortar e salva em WebP com nome ULID (seção 8.5)
    public function store(UploadedFile $file, string $field = 'shield'): string
    {
        $size = (int) config('meutime.shield.size');

        try {
            $image = (new ImageManager(new Driver))
                ->read($file->getRealPath())
                ->scaleDown(width: $size, height: $size);
            $encoded = (string) $image->toWebp(quality: 85);
        } catch (Throwable) {
            // Imagem corrompida ou formato que o GD não consegue ler
            throw ValidationException::withMessages([$field => 'Não foi possível ler essa imagem. Envie outro arquivo JPG, PNG ou WebP.']);
        }

        $path = Str::lower((string) Str::ulid()).'.webp';
        Storage::disk('shields')->put($path, $encoded);

        return $path;
    }

    // Apaga um escudo que deixou de ser usado
    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('shields')->delete($path);
        }
    }
}

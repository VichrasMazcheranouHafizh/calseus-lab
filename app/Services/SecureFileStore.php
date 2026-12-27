<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SecureFileStore
{
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const DOCUMENT_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    /**
     * @return array{path: string, original_name: string, mime: string, size: int}
     */
    public function storeImage(UploadedFile $file, string $directory, string $prefix = 'img', int $maxBytes = 5_242_880): array
    {
        return $this->store($file, $directory, $prefix, self::IMAGE_MIMES, $maxBytes, true);
    }

    /**
     * @return array{path: string, original_name: string, mime: string, size: int}
     */
    public function storeDocument(UploadedFile $file, string $directory, string $prefix = 'doc', int $maxBytes = 5_242_880): array
    {
        return $this->store($file, $directory, $prefix, self::DOCUMENT_MIMES, $maxBytes, false);
    }

    /**
     * @param  array<string, string>  $allowedMimes
     * @return array{path: string, original_name: string, mime: string, size: int}
     */
    private function store(UploadedFile $file, string $directory, string $prefix, array $allowedMimes, int $maxBytes, bool $mustBeImage): array
    {
        if (! $file->isValid()) {
            throw new BusinessRuleException('Berkas tidak valid atau gagal diunggah.');
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > $maxBytes) {
            throw new BusinessRuleException('Ukuran berkas melebihi batas yang diizinkan.');
        }

        $mime = (string) $file->getMimeType();
        if (! array_key_exists($mime, $allowedMimes)) {
            throw new BusinessRuleException('Jenis berkas tidak diizinkan.');
        }

        $realPath = $file->getRealPath();
        if ($mustBeImage) {
            $dimensions = $realPath ? @getimagesize($realPath) : false;
            if ($dimensions === false || empty($dimensions[0]) || empty($dimensions[1])) {
                throw new BusinessRuleException('Berkas gambar tidak dapat dibaca.');
            }
            if ($dimensions[0] > 8000 || $dimensions[1] > 8000) {
                throw new BusinessRuleException('Resolusi gambar terlalu besar (maksimal 8000 piksel).');
            }
        }

        $extension = $allowedMimes[$mime];
        $filename = $prefix.'-'.Str::lower(Str::random(24)).'.'.$extension;
        $directory = trim($directory, '/');
        $path = $file->storeAs($directory, $filename, 'local');

        if ($path === false) {
            throw new BusinessRuleException('Berkas gagal disimpan. Silakan coba lagi.');
        }

        return [
            'path' => $path,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 150, ''),
            'mime' => $mime,
            'size' => $size,
        ];
    }

    public function delete(?string $path): void
    {
        if (filled($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}

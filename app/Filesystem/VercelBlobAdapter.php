<?php

namespace App\Filesystem;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCheckExistence;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToDeleteDirectory;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToSetVisibility;
use League\Flysystem\UnableToWriteFile;
use League\Flysystem\Visibility;

/**
 * Adapter Flysystem untuk Vercel Blob versi privat.
 *
 * Semua berkas sensitif (foto pelanggan, bukti pembayaran, Care Passport)
 * disimpan di Blob Store privat. URL blob tidak bisa diakses publik tanpa
 * token, dan aplikasi tetap melayaninya lewat route yang sudah terautorisasi.
 */
class VercelBlobAdapter implements FilesystemAdapter
{
    private const API_VERSION = '13';

    private string $storeId;

    /** @var array<string, FileAttributes> */
    private array $metadataCache = [];

    public function __construct(
        private readonly string $token,
        private readonly string $apiUrl = 'https://vercel.com/api/blob',
        private readonly int $cacheControlMaxAge = 60,
        ?string $storeId = null,
    ) {
        $this->storeId = $storeId ?: (explode('_', $token)[3] ?? '');

        if ($this->token === '' || $this->storeId === '') {
            throw new \InvalidArgumentException('Token Vercel Blob tidak valid atau tidak tersedia.');
        }
    }

    public function fileExists(string $path): bool
    {
        try {
            $response = Http::withToken($this->token)
                ->timeout(20)
                ->head($this->blobUrl($path));

            if ($response->successful()) {
                return true;
            }

            if ($response->status() === 404) {
                return false;
            }

            throw new \RuntimeException('Vercel Blob menanggapi dengan status '.$response->status().'.');
        } catch (\Throwable $e) {
            throw UnableToCheckExistence::forLocation($path, $e);
        }
    }

    public function directoryExists(string $path): bool
    {
        return in_array(trim($path, '/'), ['', '.'], true);
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $contentType = $config->get('mimetype') ?: $this->guessMimeType($path);

        try {
            $response = $this->apiRequest()
                ->withHeaders([
                    'x-vercel-blob-access' => 'private',
                    'x-add-random-suffix' => '0',
                    'x-allow-overwrite' => '1',
                    'x-content-type' => $contentType,
                    'x-cache-control-max-age' => (string) $this->cacheControlMaxAge,
                ])
                ->withBody($contents, $contentType)
                ->put($this->apiUrl('/?'.http_build_query(['pathname' => $path])));

            $this->ensureSuccessful($response, 'menulis');
        } catch (\Throwable $e) {
            throw UnableToWriteFile::atLocation($path, $e->getMessage(), $e);
        }

        $this->metadataCache = [];
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $body = stream_get_contents($contents);

        if ($body === false) {
            throw UnableToWriteFile::atLocation($path, 'Stream tidak dapat dibaca.');
        }

        $this->write($path, $body, $config);
    }

    public function read(string $path): string
    {
        try {
            $response = Http::withToken($this->token)
                ->timeout(30)
                ->get($this->blobUrl($path).'?cache=0');

            if ($response->status() === 404) {
                throw new \RuntimeException('Berkas tidak ditemukan.');
            }

            $this->ensureSuccessful($response, 'membaca');

            return $response->body();
        } catch (\Throwable $e) {
            throw UnableToReadFile::fromLocation($path, $e->getMessage(), $e);
        }
    }

    /**
     * @return resource
     */
    public function readStream(string $path)
    {
        $contents = $this->read($path);
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw UnableToReadFile::fromLocation($path, 'Stream sementara tidak dapat dibuat.');
        }

        fwrite($stream, $contents);
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        if (trim($path) === '') {
            return;
        }

        try {
            $response = $this->apiRequest()
                ->withHeaders(['content-type' => 'application/json'])
                ->post($this->apiUrl('/delete'), [
                    'urls' => [$this->blobUrl($path)],
                ]);

            if ($response->status() === 404) {
                return;
            }

            $this->ensureSuccessful($response, 'menghapus');
        } catch (\Throwable $e) {
            throw UnableToDeleteFile::atLocation($path, $e->getMessage(), $e);
        }

        $this->metadataCache = [];
    }

    public function deleteDirectory(string $path): void
    {
        try {
            $prefix = trim($path, '/');
            $prefix = $prefix === '' ? '' : $prefix.'/';

            foreach ($this->listContents($prefix === '' ? '' : rtrim($prefix, '/'), true) as $item) {
                if ($item instanceof FileAttributes) {
                    $this->delete($item->path());
                }
            }
        } catch (\Throwable $e) {
            throw UnableToDeleteDirectory::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Vercel Blob tidak membutuhkan direktori fisik; folder adalah bagian dari pathname.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        if ($visibility !== Visibility::PRIVATE) {
            throw UnableToSetVisibility::atLocation($path, 'Blob store ini hanya mendukung akses privat.');
        }
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, visibility: Visibility::PRIVATE);
    }

    public function mimeType(string $path): FileAttributes
    {
        return $this->fetchMetadata($path, 'mimeType');
    }

    public function lastModified(string $path): FileAttributes
    {
        return $this->fetchMetadata($path, 'lastModified');
    }

    public function fileSize(string $path): FileAttributes
    {
        return $this->fetchMetadata($path, 'fileSize');
    }

    /**
     * @return iterable<FileAttributes|DirectoryAttributes>
     */
    public function listContents(string $path, bool $deep): iterable
    {
        $prefix = trim($path, '/');
        $cursor = null;
        $seenDirectories = [];

        do {
            $query = ['limit' => 1000];

            if ($prefix !== '') {
                $query['prefix'] = $prefix.'/';
            }

            if ($cursor) {
                $query['cursor'] = $cursor;
            }

            $response = $this->apiRequest()->get($this->apiUrl('/?'.http_build_query($query)));
            $this->ensureSuccessful($response, 'membaca daftar berkas');

            $payload = $response->json();

            foreach (($payload['blobs'] ?? []) as $blob) {
                $pathname = (string) ($blob['pathname'] ?? '');

                if ($pathname === '') {
                    continue;
                }

                $relative = $prefix === '' ? $pathname : ltrim(substr($pathname, strlen($prefix)), '/');

                if (! $deep && str_contains($relative, '/')) {
                    $directory = ($prefix === '' ? '' : $prefix.'/').strstr($relative, '/', true);

                    if ($directory !== false && ! isset($seenDirectories[$directory])) {
                        $seenDirectories[$directory] = true;
                        yield new DirectoryAttributes($directory);

                        continue;
                    }

                    continue;
                }

                if ($prefix !== '' && str_contains($relative, '/') && ! $deep) {
                    continue;
                }

                yield new FileAttributes(
                    path: $pathname,
                    fileSize: isset($blob['size']) ? (int) $blob['size'] : null,
                    visibility: Visibility::PRIVATE,
                    lastModified: isset($blob['uploadedAt']) ? strtotime((string) $blob['uploadedAt']) ?: null : null,
                );
            }

            $cursor = $payload['hasMore'] ?? false ? ($payload['cursor'] ?? null) : null;
        } while ($cursor);
    }

    public function move(string $source, string $destination, Config $config): void
    {
        try {
            $this->copy($source, $destination, $config);
            $this->delete($source);
        } catch (\Throwable $e) {
            throw UnableToMoveFile::fromLocationTo($source, $destination, $e);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        try {
            $contents = $this->read($source);
            $this->write($destination, $contents, $config);
        } catch (\Throwable $e) {
            throw UnableToCopyFile::fromLocationTo($source, $destination, $e);
        }
    }

    protected function fetchMetadata(string $path, string $attribute): FileAttributes
    {
        if (isset($this->metadataCache[$path])) {
            return $this->metadataCache[$path];
        }

        try {
            $response = Http::withToken($this->token)
                ->timeout(20)
                ->head($this->blobUrl($path));

            if ($response->status() === 404) {
                throw new \RuntimeException('Berkas tidak ditemukan.');
            }

            $this->ensureSuccessful($response, 'membaca metadata');

            $lastModified = $response->header('Last-Modified');
            $attributes = new FileAttributes(
                path: $path,
                fileSize: $response->header('Content-Length') !== '' ? (int) $response->header('Content-Length') : null,
                visibility: Visibility::PRIVATE,
                lastModified: $lastModified !== '' ? (strtotime($lastModified) ?: null) : null,
                mimeType: $response->header('Content-Type') ?: $this->guessMimeType($path),
            );

            return $this->metadataCache[$path] = $attributes;
        } catch (\Throwable $e) {
            throw match ($attribute) {
                'mimeType' => UnableToRetrieveMetadata::mimeType($path, $e->getMessage(), $e),
                'lastModified' => UnableToRetrieveMetadata::lastModified($path, $e->getMessage(), $e),
                'fileSize' => UnableToRetrieveMetadata::fileSize($path, $e->getMessage(), $e),
                default => UnableToRetrieveMetadata::create($path, $attribute, $e->getMessage(), $e),
            };
        }
    }

    protected function apiRequest(): PendingRequest
    {
        return Http::withToken($this->token)
            ->withHeaders([
                'x-vercel-blob-store-id' => $this->storeId,
                'x-api-version' => self::API_VERSION,
            ])
            ->timeout(30);
    }

    protected function apiUrl(string $path): string
    {
        return rtrim($this->apiUrl, '/').$path;
    }

    protected function blobUrl(string $path): string
    {
        $encoded = implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));

        return 'https://'.$this->storeId.'.private.blob.vercel-storage.com/'.$encoded;
    }

    protected function ensureSuccessful(Response $response, string $action): void
    {
        if (! $response->successful()) {
            $message = $response->json('error.message') ?: mb_substr($response->body(), 0, 300);

            throw new \RuntimeException("Gagal {$action} berkas di Vercel Blob (HTTP {$response->status()}): {$message}");
        }
    }

    protected function guessMimeType(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            'svg' => 'image/svg+xml',
            'txt', 'log' => 'text/plain',
            'csv' => 'text/csv',
            'json' => 'application/json',
            default => 'application/octet-stream',
        };
    }
}

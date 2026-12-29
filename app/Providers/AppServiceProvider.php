<?php

namespace App\Providers;

use App\Database\NeonPostgresConnector;
use App\Filesystem\VercelBlobAdapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem as Flysystem;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind('db.connector.pgsql', NeonPostgresConnector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Local Vercel emulators redact sensitive values as [SENSITIVE].
        // Never use that placeholder as Laravel's encryption key.
        if (app()->environment('production') && env('VERCEL') && env('APP_KEY') === '[SENSITIVE]') {
            config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        }

        Storage::extend('vercel-blob', function ($app, array $config): FilesystemAdapter {
            $adapter = new VercelBlobAdapter(
                token: (string) ($config['token'] ?? ''),
                apiUrl: (string) ($config['api_url'] ?? 'https://vercel.com/api/blob'),
                cacheControlMaxAge: (int) ($config['cache_control_max_age'] ?? 60),
                storeId: filled($config['store_id'] ?? null) ? (string) $config['store_id'] : null,
            );

            return new FilesystemAdapter(
                new Flysystem($adapter, $config),
                $adapter,
                $config,
            );
        });

        // Dompdf menulis cache font ke disk. Di Vercel disk proyek bersifat
        // read-only, jadi arahkan ke /tmp melalui DOMPDF_FONT_DIR.
        $fontDirectory = env('DOMPDF_FONT_DIR');

        if (filled($fontDirectory)) {
            File::ensureDirectoryExists($fontDirectory);

            config([
                'dompdf.options.font_dir' => $fontDirectory,
                'dompdf.options.font_cache' => env('DOMPDF_FONT_CACHE', $fontDirectory),
                'dompdf.options.temp_dir' => env('DOMPDF_TEMP_DIR', sys_get_temp_dir()),
            ]);
        }
    }
}

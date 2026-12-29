<?php

namespace App\Database;

use Illuminate\Database\Connectors\PostgresConnector;

class NeonPostgresConnector extends PostgresConnector
{
    /**
     * Tambahkan opsi DSN mentah (mis. options=endpoint=ep-... untuk Neon).
     *
     * libpq di runtime Vercel belum mendukung SNI sehingga Neon meminta
     * endpoint ID dikirim lewat parameter options, bukan server_options.
     */
    protected function getDsn(array $config)
    {
        $dsn = parent::getDsn($config);

        if (filled($config['dsn_options'] ?? null)) {
            $dsn .= ';options='.$config['dsn_options'];
        }

        return $dsn;
    }
}

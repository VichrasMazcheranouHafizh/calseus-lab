<?php

namespace App\Database;

use Illuminate\Database\Connectors\PostgresConnector;
use PDO;

class NeonPostgresConnector extends PostgresConnector
{
    /**
     * Pooler Neon (PgBouncer) tidak mendukung prepared statement sisi server
     * yang melewati batas transaksi. Nonaktifkan prepare sisi server tanpa
     * mengaktifkan emulasi PDO, agar binding boolean tetap bertipe benar.
     */
    public function getOptions(array $config)
    {
        $options = parent::getOptions($config);

        if (defined('PDO::PGSQL_ATTR_DISABLE_PREPARES')) {
            $options[PDO::PGSQL_ATTR_DISABLE_PREPARES] = true;
        }

        return $options;
    }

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

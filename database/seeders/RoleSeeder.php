<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $descriptions = [
            Role::OWNER => 'Akses penuh, pengguna, layanan, laporan keuangan, dan konfigurasi sistem.',
            Role::OPERATOR => 'Pesanan, inspeksi, Care Passport, pengerjaan, QC, dan pemakaian bahan.',
            Role::MARKETING => 'Katalog layanan, konten promosi, dan statistik pemasaran nonfinansial.',
            Role::FINANCE => 'Pembayaran, pengeluaran, persediaan, pemasok, dan laporan keuangan.',
            Role::CUSTOMER => 'Portal pribadi untuk melihat pesanan, Care Passport, dan invoice sendiri.',
        ];

        foreach (Role::labels() as $slug => $name) {
            Role::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $descriptions[$slug] ?? null]
            );
        }
    }
}

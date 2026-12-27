<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'code' => 'FC',
                'name' => 'Fast Clean',
                'category' => 'cleaning',
                'description' => 'Pembersihan dasar untuk sepatu dengan tingkat kotoran ringan.',
                'price_min' => 15000,
                'price_max' => null,
            ],
            [
                'code' => 'DC',
                'name' => 'Deep Clean',
                'category' => 'cleaning',
                'description' => 'Pembersihan sepatu secara lebih menyeluruh; layanan utama Calseus Lab.',
                'price_min' => 30000,
                'price_max' => null,
            ],
            [
                'code' => 'UNY',
                'name' => 'Unyellowing (Midsole)',
                'category' => 'restoration',
                'description' => 'Perawatan untuk mengurangi tampilan kekuningan pada midsole.',
                'price_min' => 40000,
                'price_max' => null,
            ],
            [
                'code' => 'REC',
                'name' => 'Recolour (Midsole/Upper)',
                'category' => 'restoration',
                'description' => 'Pewarnaan ulang pada bagian midsole atau upper.',
                'price_min' => 50000,
                'price_max' => 100000,
            ],
            [
                'code' => 'REG',
                'name' => 'ReGlue',
                'category' => 'restoration',
                'description' => 'Perbaikan bagian sol sepatu yang terlepas menggunakan lem khusus.',
                'price_min' => 15000,
                'price_max' => 30000,
            ],
            [
                'code' => 'SEW',
                'name' => 'Sewing',
                'category' => 'repair',
                'description' => 'Perbaikan sepatu melalui proses penjahitan pada bagian yang diperlukan.',
                'price_min' => 40000,
                'price_max' => null,
            ],
        ];

        foreach ($services as $index => $service) {
            Service::query()->updateOrCreate(
                ['code' => $service['code']],
                array_merge($service, [
                    'slug' => Str::slug($service['name']),
                    'estimated_hours' => null,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ])
            );
        }
    }
}

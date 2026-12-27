<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\SopTemplate;
use Illuminate\Database\Seeder;

class SopTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Service::query()->orderBy('sort_order')->get() as $service) {
            SopTemplate::query()->firstOrCreate(
                ['service_id' => $service->id],
                [
                    'name' => 'SOP '.$service->name,
                    'description' => 'Template checklist layanan '.$service->name.'. Langkah kerja belum diisi dan perlu disusun oleh pemilik usaha agar sesuai praktik operasional Calseus Lab.',
                    'is_active' => true,
                ]
            );
        }
    }
}

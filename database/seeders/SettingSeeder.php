<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'store_name', 'value' => 'Calseus Lab', 'group' => 'general', 'label' => 'Nama usaha', 'type' => 'text', 'sort_order' => 1],
            ['key' => 'store_tagline', 'value' => 'Shoe Care Management System', 'group' => 'general', 'label' => 'Tagline', 'type' => 'text', 'sort_order' => 2],
            ['key' => 'store_phone', 'value' => '', 'group' => 'general', 'label' => 'Nomor WhatsApp usaha', 'type' => 'text', 'sort_order' => 3],
            ['key' => 'store_address', 'value' => 'Surabaya Utara', 'group' => 'general', 'label' => 'Alamat / area layanan', 'type' => 'textarea', 'sort_order' => 4],
            ['key' => 'service_area', 'value' => 'Surabaya Utara, Surabaya Barat', 'group' => 'general', 'label' => 'Area layanan', 'type' => 'text', 'sort_order' => 5],
            ['key' => 'appointment_location', 'value' => '', 'group' => 'general', 'label' => 'Lokasi drop-off / meeting point', 'type' => 'textarea', 'sort_order' => 6],
            ['key' => 'payment_instructions', 'value' => '', 'group' => 'general', 'label' => 'Instruksi pembayaran pelanggan', 'type' => 'textarea', 'sort_order' => 6],
            ['key' => 'appointment_days', 'value' => '1,2,3,4,5,6', 'group' => 'general', 'label' => 'Hari appointment (0 Minggu – 6 Sabtu)', 'type' => 'text', 'sort_order' => 7],
            ['key' => 'appointment_hours', 'value' => '10:00,12:00,14:00,16:00', 'group' => 'general', 'label' => 'Jam appointment', 'type' => 'text', 'sort_order' => 8],
            ['key' => 'appointment_capacity', 'value' => '2', 'group' => 'general', 'label' => 'Kapasitas per slot', 'type' => 'number', 'sort_order' => 9],
            ['key' => 'store_instagram', 'value' => '@calseus_lab', 'group' => 'general', 'label' => 'Akun Instagram', 'type' => 'text', 'sort_order' => 5],
            ['key' => 'invoice_footer', 'value' => 'Terima kasih telah merawat sepatu Anda bersama Calseus Lab.', 'group' => 'general', 'label' => 'Catatan kaki invoice', 'type' => 'text', 'sort_order' => 6],
            ['key' => 'owner_hourly_rate', 'value' => '15000', 'group' => 'financial', 'label' => 'Tarif tenaga kerja pemilik per jam (Rp)', 'type' => 'number', 'sort_order' => 10],
            ['key' => 'baseline_weekly_shoes', 'value' => '17', 'group' => 'targets', 'label' => 'Baseline pasang per minggu (proposal)', 'type' => 'number', 'sort_order' => 20],
            ['key' => 'target_weekly_shoes', 'value' => '20', 'group' => 'targets', 'label' => 'Target pasang per minggu', 'type' => 'number', 'sort_order' => 21],
            ['key' => 'baseline_weekly_revenue', 'value' => '515000', 'group' => 'targets', 'label' => 'Omzet indikatif baseline per minggu (Rp)', 'type' => 'number', 'sort_order' => 22],
            ['key' => 'target_weekly_revenue', 'value' => '606000', 'group' => 'targets', 'label' => 'Target omzet indikatif per minggu (Rp)', 'type' => 'number', 'sort_order' => 23],
            ['key' => 'opening_cash_balance', 'value' => '', 'group' => 'opening', 'label' => 'Saldo kas awal (Rp)', 'type' => 'number', 'sort_order' => 30],
            ['key' => 'opening_liabilities', 'value' => '', 'group' => 'opening', 'label' => 'Saldo kewajiban awal (Rp)', 'type' => 'number', 'sort_order' => 31],
            ['key' => 'opening_equity', 'value' => '', 'group' => 'opening', 'label' => 'Saldo ekuitas awal (Rp)', 'type' => 'number', 'sort_order' => 32],
            ['key' => 'opening_balance_date', 'value' => '', 'group' => 'opening', 'label' => 'Tanggal saldo awal', 'type' => 'date', 'sort_order' => 33],
            ['key' => 'opening_balance_validated', 'value' => '0', 'group' => 'opening', 'label' => 'Saldo awal tervalidasi', 'type' => 'boolean', 'sort_order' => 34],
            ['key' => 'demo_mode', 'value' => '0', 'group' => 'general', 'label' => 'Mode demonstrasi', 'type' => 'boolean', 'sort_order' => 99],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->firstOrCreate(['key' => $setting['key']], $setting);
        }

        SystemSetting::flushCache();
    }
}

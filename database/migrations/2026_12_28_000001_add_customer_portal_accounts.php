<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('customer_id')
                ->nullable()
                ->unique()
                ->after('role_id')
                ->constrained('customers')
                ->nullOnDelete();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->timestamp('privacy_consented_at')->nullable()->after('registered_at');
        });

        DB::table('roles')->updateOrInsert(
            ['slug' => 'customer'],
            [
                'name' => 'Pelanggan',
                'description' => 'Portal pribadi untuk melihat pesanan, Care Passport, dan invoice sendiri.',
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        foreach ([
            ['key' => 'service_area', 'value' => 'Surabaya Utara, Surabaya Barat', 'group' => 'general', 'label' => 'Area layanan', 'type' => 'text', 'sort_order' => 5],
            ['key' => 'appointment_location', 'value' => '', 'group' => 'general', 'label' => 'Lokasi drop-off / meeting point', 'type' => 'textarea', 'sort_order' => 6],
            ['key' => 'payment_instructions', 'value' => '', 'group' => 'general', 'label' => 'Instruksi pembayaran pelanggan', 'type' => 'textarea', 'sort_order' => 6],
            ['key' => 'appointment_days', 'value' => '1,2,3,4,5,6', 'group' => 'general', 'label' => 'Hari appointment (0 Minggu – 6 Sabtu)', 'type' => 'text', 'sort_order' => 7],
            ['key' => 'appointment_hours', 'value' => '10:00,12:00,14:00,16:00', 'group' => 'general', 'label' => 'Jam appointment', 'type' => 'text', 'sort_order' => 8],
            ['key' => 'appointment_capacity', 'value' => '2', 'group' => 'general', 'label' => 'Kapasitas per slot', 'type' => 'number', 'sort_order' => 9],
        ] as $setting) {
            DB::table('system_settings')->updateOrInsert(
                ['key' => $setting['key']],
                [...$setting, 'updated_at' => now(), 'created_at' => now()],
            );
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropUnique(['customer_id']);
            $table->dropColumn('customer_id');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('privacy_consented_at');
        });
    }
};

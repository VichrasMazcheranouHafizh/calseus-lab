<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_notifications')) {
            Schema::create('customer_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->string('type', 40);
                $table->string('title', 160);
                $table->text('body');
                $table->string('url', 500)->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->index(['customer_id', 'read_at', 'created_at']);
            });
        }

        if (! Schema::hasTable('customer_reviews')) {
            Schema::create('customer_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
                $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
                $table->unsignedTinyInteger('rating');
                $table->string('title', 120);
                $table->text('body');
                $table->boolean('is_visible')->default(false);
                $table->text('response')->nullable();
                $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('moderated_at')->nullable();
                $table->timestamps();
                $table->index(['is_visible', 'created_at']);
            });
        }

        if (! Schema::hasTable('customer_payment_submissions')) {
            Schema::create('customer_payment_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('payment_id')->nullable()->unique()->constrained('payments')->nullOnDelete();
                $table->decimal('amount', 14, 2);
                $table->string('method', 20);
                $table->string('reference_number', 100)->nullable();
                $table->string('proof_path');
                $table->string('status', 20)->default('pending');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();
                $table->index(['customer_id', 'status', 'created_at']);
                $table->index(['order_id', 'status']);
            });
        }

        if (! DB::table('system_settings')->where('key', 'payment_instructions')->exists()) {
            DB::table('system_settings')->insert([
                'key' => 'payment_instructions',
                'value' => '',
                'group' => 'general',
                'label' => 'Instruksi pembayaran pelanggan',
                'type' => 'textarea',
                'sort_order' => 6,
                'updated_at' => now(),
                'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('system_settings')->where('key', 'payment_instructions')->delete();
        Schema::dropIfExists('customer_payment_submissions');
        Schema::dropIfExists('customer_reviews');
        Schema::dropIfExists('customer_notifications');
    }
};

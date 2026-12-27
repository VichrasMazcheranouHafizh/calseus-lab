<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('appointment_slots')) {
            Schema::create('appointment_slots', function (Blueprint $table) {
                $table->id();
                $table->dateTime('starts_at')->unique();
                $table->unsignedSmallInteger('capacity')->default(2);
                $table->unsignedSmallInteger('reserved_count')->default(0);
                $table->boolean('is_open')->default(true);
                $table->timestamps();
                $table->index(['is_open', 'starts_at']);
            });
        }

        if (! Schema::hasTable('customer_appointments')) {
            Schema::create('customer_appointments', function (Blueprint $table) {
                $table->id();
                $table->string('booking_number', 24)->unique();
                $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
                $table->foreignId('appointment_slot_id')->constrained('appointment_slots')->restrictOnDelete();
                $table->foreignId('order_id')->nullable()->unique()->constrained('orders')->nullOnDelete();
                $table->string('status', 24)->default('pending');
                $table->string('appointment_type', 24)->default('dropoff');
                $table->string('area', 120)->nullable();
                $table->text('address')->nullable();
                $table->string('location_notes', 500)->nullable();
                $table->text('customer_notes')->nullable();
                $table->text('internal_notes')->nullable();
                $table->boolean('inspection_requested')->default(false);
                $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();
                $table->index(['customer_id', 'status', 'created_at']);
            });
        }

        if (! Schema::hasTable('customer_appointment_shoes')) {
            Schema::create('customer_appointment_shoes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('appointment_id')->constrained('customer_appointments')->cascadeOnDelete();
                $table->foreignId('order_shoe_id')->nullable()->constrained('order_shoes')->nullOnDelete();
                $table->unsignedSmallInteger('shoe_number');
                $table->string('shoe_type', 80);
                $table->string('brand', 80)->nullable();
                $table->string('model', 100)->nullable();
                $table->string('color', 50)->nullable();
                $table->string('material', 80)->nullable();
                $table->text('condition_notes')->nullable();
                $table->boolean('service_unknown')->default(false);
                $table->timestamps();
                $table->unique(['appointment_id', 'shoe_number']);
            });
        }

        if (! Schema::hasTable('customer_appointment_services')) {
            Schema::create('customer_appointment_services', function (Blueprint $table) {
                $table->id();
                $table->foreignId('appointment_shoe_id')->constrained('customer_appointment_shoes')->cascadeOnDelete();
                $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
                $table->string('service_name', 100);
                $table->decimal('estimate_min', 14, 2);
                $table->decimal('estimate_max', 14, 2)->nullable();
                $table->timestamps();
                $table->unique(['appointment_shoe_id', 'service_id'], 'appointment_service_unique');
            });
        } elseif (! Schema::hasIndex('customer_appointment_services', 'appointment_service_unique', 'unique')) {
            Schema::table('customer_appointment_services', function (Blueprint $table) {
                $table->unique(['appointment_shoe_id', 'service_id'], 'appointment_service_unique');
            });
        }

        if (! Schema::hasTable('customer_appointment_photos')) {
            Schema::create('customer_appointment_photos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('appointment_shoe_id')->constrained('customer_appointment_shoes')->cascadeOnDelete();
                $table->string('path');
                $table->string('original_name');
                $table->string('mime', 80);
                $table->unsignedInteger('size');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_appointment_photos');
        Schema::dropIfExists('customer_appointment_services');
        Schema::dropIfExists('customer_appointment_shoes');
        Schema::dropIfExists('customer_appointments');
        Schema::dropIfExists('appointment_slots');
    }
};

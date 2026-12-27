<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_shoe_id')->unique()->constrained('order_shoes')->cascadeOnDelete();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('inspected_at')->nullable();
            $table->string('upper_condition', 20);
            $table->string('midsole_condition', 20);
            $table->string('outsole_condition', 20);
            $table->string('stitching_condition', 20);
            $table->string('glue_condition', 20);
            $table->string('other_damage_condition', 20);
            $table->string('condition_grade', 20);
            $table->text('damage_description')->nullable();
            $table->text('inspector_notes')->nullable();
            $table->text('recommendation_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('care_passports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_shoe_id')->unique()->constrained('order_shoes')->cascadeOnDelete();
            $table->string('passport_number', 24)->unique();
            $table->string('qc_status', 20)->default('pending');
            $table->text('after_notes')->nullable();
            $table->text('aftercare_instructions')->nullable();
            $table->timestamp('final_checked_at')->nullable();
            $table->foreignId('final_operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('passport_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('care_passport_id')->constrained('care_passports')->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 80);
            $table->unsignedInteger('size');
            $table->string('caption', 160)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['care_passport_id', 'type']);
        });

        Schema::create('quality_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('care_passport_id')->constrained('care_passports')->cascadeOnDelete();
            $table->foreignId('order_shoe_id')->constrained('order_shoes')->cascadeOnDelete();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('cleanliness_ok');
            $table->boolean('dryness_ok');
            $table->boolean('glue_ok');
            $table->boolean('stitching_ok');
            $table->boolean('finishing_ok');
            $table->boolean('service_conformity_ok');
            $table->text('notes')->nullable();
            $table->boolean('passed');
            $table->timestamp('checked_at');
            $table->timestamps();

            $table->index(['care_passport_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_checks');
        Schema::dropIfExists('passport_photos');
        Schema::dropIfExists('care_passports');
        Schema::dropIfExists('inspections');
    }
};

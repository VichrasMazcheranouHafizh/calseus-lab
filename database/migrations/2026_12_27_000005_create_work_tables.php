<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sop_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('service_id');
        });

        Schema::create('sop_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sop_template_id')->constrained('sop_templates')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(1);
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->timestamps();

            $table->index(['sop_template_id', 'position']);
        });

        Schema::create('treatment_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_service_id')->unique()->constrained('order_services')->cascadeOnDelete();
            $table->foreignId('order_shoe_id')->constrained('order_shoes')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('in_progress');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('sop_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('treatment_record_id')->constrained('treatment_records')->cascadeOnDelete();
            $table->foreignId('sop_step_id')->nullable()->constrained('sop_steps')->nullOnDelete();
            $table->string('step_title', 180);
            $table->boolean('is_required')->default(true);
            $table->boolean('is_checked')->default(false);
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->index(['treatment_record_id', 'is_checked']);
        });

        Schema::create('work_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('order_shoe_id')->constrained('order_shoes')->cascadeOnDelete();
            $table->foreignId('order_service_id')->constrained('order_services')->cascadeOnDelete();
            $table->foreignId('treatment_record_id')->constrained('treatment_records')->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['operator_id', 'started_at']);
            $table->index(['order_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_logs');
        Schema::dropIfExists('sop_completions');
        Schema::dropIfExists('treatment_records');
        Schema::dropIfExists('sop_steps');
        Schema::dropIfExists('sop_templates');
    }
};

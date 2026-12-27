<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 20)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('status', 30)->default('new');
            $table->string('status_before_approval', 30)->nullable();
            $table->unsignedSmallInteger('approval_round')->default(1);
            $table->date('estimated_completion_date')->nullable();
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('approved_total', 14, 2)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('approved_by_name')->nullable();
            $table->text('approval_notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_to_qc_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('completed_at');
        });

        Schema::create('order_shoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedSmallInteger('shoe_number');
            $table->string('shoe_type', 80);
            $table->string('brand', 80)->nullable();
            $table->string('material', 80)->nullable();
            $table->string('color', 50)->nullable();
            $table->string('size', 20)->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'shoe_number']);
        });

        Schema::create('order_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('order_shoe_id')->constrained('order_shoes')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('service_code', 20);
            $table->string('service_name', 100);
            $table->string('service_category', 30)->nullable();
            $table->decimal('price', 14, 2);
            $table->string('status', 20)->default('recommended');
            $table->boolean('is_additional')->default(false);
            $table->unsignedSmallInteger('approval_batch')->default(1);
            $table->timestamp('price_locked_at')->nullable();
            $table->timestamp('recommended_at')->useCurrent();
            $table->foreignId('recommended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('recommendation_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_services');
        Schema::dropIfExists('order_shoes');
        Schema::dropIfExists('orders');
    }
};

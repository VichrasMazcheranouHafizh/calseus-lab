<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('category', 30);
            $table->text('description')->nullable();
            $table->decimal('price_min', 14, 2);
            $table->decimal('price_max', 14, 2)->nullable();
            $table->unsignedSmallInteger('estimated_hours')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('service_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('old_price_min', 14, 2)->nullable();
            $table->decimal('old_price_max', 14, 2)->nullable();
            $table->decimal('new_price_min', 14, 2);
            $table->decimal('new_price_max', 14, 2)->nullable();
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['service_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_price_histories');
        Schema::dropIfExists('services');
    }
};

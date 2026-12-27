<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code', 20)->unique();
            $table->string('name', 120);
            $table->string('whatsapp', 30);
            $table->string('area', 120)->nullable();
            $table->text('address')->nullable();
            $table->string('category', 30)->default('masyarakat_umum');
            $table->text('notes')->nullable();
            $table->date('registered_at');
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['name', 'whatsapp']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};

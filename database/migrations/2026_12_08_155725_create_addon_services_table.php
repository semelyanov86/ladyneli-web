<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addon_services', function (Blueprint $table): void {
            $table->id();
            $table->string('crm_code', 64)->unique();
            $table->string('vtiger_id', 64)->nullable()->index();
            $table->string('slug', 120)->unique();
            $table->string('category', 40);
            $table->string('city_scope', 32)->default('all');
            $table->decimal('price_eur', 10, 2)->nullable();
            $table->boolean('price_is_from')->default(false);
            $table->string('price_unit', 40)->default('per_order');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->json('title');
            $table->json('description')->nullable();
            $table->json('note')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
            $table->index(['category', 'is_active']);
            $table->index(['city_scope', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addon_services');
    }
};

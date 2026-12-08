<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('crm_code', 64)->unique();
            $table->string('vtiger_id', 64)->nullable()->index();
            $table->string('slug', 120)->unique();
            $table->string('tier', 40);
            $table->string('format', 40);
            $table->decimal('price_eur', 10, 2)->nullable();
            $table->decimal('weekend_price_eur', 10, 2)->nullable();
            $table->boolean('price_is_from')->default(false);
            $table->string('processing_days', 100)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->json('title');
            $table->json('pitch')->nullable();
            $table->json('description')->nullable();
            $table->json('includes')->nullable();
            $table->json('note')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
            $table->index(['city_id', 'is_active', 'sort_order']);
            $table->index(['tier', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};

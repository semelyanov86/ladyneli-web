<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('brand_name', 120)->default('Lady Neli');
            $table->string('phone', 50)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('whatsapp_url', 500)->nullable();
            $table->string('telegram_url', 500)->nullable();
            $table->string('viber_url', 500)->nullable();
            $table->json('working_hours')->nullable();
            $table->string('legal_name', 150)->default('Lady Neli LLC');
            $table->string('legal_registration_number', 100)->nullable();
            $table->json('legal_address')->nullable();
            $table->json('legal_notice')->nullable();
            $table->json('social_links')->nullable();
            $table->string('ga4_measurement_id', 64)->nullable();
            $table->string('gtm_id', 64)->nullable();
            $table->string('google_ads_id', 64)->nullable();
            $table->timestamp('last_crm_sync_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};

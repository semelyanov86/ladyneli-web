<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('external_lead_id', 100)->unique();
            $table->string('form_id', 20);
            $table->string('locale', 5);
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 150);
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('contact_channel', 50);
            $table->string('city', 100)->nullable();
            $table->string('package_tier', 100)->nullable();
            $table->date('desired_date')->nullable();
            $table->string('desired_date_note', 255)->nullable();
            $table->string('partner1_citizenship', 100)->nullable();
            $table->string('partner2_citizenship', 100)->nullable();
            $table->string('legalization_country', 100)->nullable();
            $table->text('message')->nullable();
            $table->json('inquiry_topics')->nullable();
            $table->json('form_payload');
            $table->json('attribution');
            $table->boolean('consent_analytics')->default(false);
            $table->boolean('consent_marketing')->default(false);
            $table->string('lead_source', 100);
            $table->string('crm_status', 20)->default('pending');
            $table->string('vtiger_lead_id', 64)->nullable()->index();
            $table->unsignedSmallInteger('crm_attempts')->default(0);
            $table->timestamp('crm_synced_at')->nullable();
            $table->text('crm_last_error')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['crm_status', 'created_at']);
            $table->index(['form_id', 'created_at']);
            $table->index(['locale', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_submissions');
    }
};

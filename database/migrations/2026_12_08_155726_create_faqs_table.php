<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table): void {
            $table->id();
            $table->string('crm_code', 64)->nullable();
            $table->string('vtiger_id', 64)->nullable()->index();
            $table->string('locale', 5);
            $table->string('category', 100);
            $table->text('question');
            $table->text('answer');
            $table->string('source', 20)->default('local');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['locale', 'is_active', 'sort_order']);
            $table->unique(['crm_code', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};

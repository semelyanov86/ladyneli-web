<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('post_categories')->cascadeOnDelete();
            $table->string('code', 16)->nullable()->unique();
            $table->string('slug', 160)->unique();
            $table->string('cover_image', 500)->nullable();
            $table->string('target_form', 16);
            $table->string('source_topic', 150)->nullable();
            $table->unsignedSmallInteger('reading_time_minutes')->default(5);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('title');
            $table->json('lead')->nullable();
            $table->json('audience')->nullable();
            $table->json('goal')->nullable();
            $table->json('body')->nullable();
            $table->json('sections_json')->nullable();
            $table->json('cta_title')->nullable();
            $table->json('cta_button')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->timestamps();

            $table->index(['is_published', 'published_at']);
            $table->index(['category_id', 'is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};

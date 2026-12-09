<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PostTargetForm;
use App\Models\Concerns\HasTranslations;
use App\Services\ContentCacheService;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property PostTargetForm|null $target_form
 */
#[Fillable([
    'category_id',
    'code',
    'slug',
    'cover_image',
    'target_form',
    'source_topic',
    'reading_time_minutes',
    'is_published',
    'published_at',
    'sort_order',
    'title',
    'lead',
    'audience',
    'goal',
    'body',
    'sections_json',
    'cta_title',
    'cta_button',
    'seo_title',
    'seo_description',
])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_form' => PostTargetForm::class,
            'reading_time_minutes' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
            'title' => 'array',
            'lead' => 'array',
            'audience' => 'array',
            'goal' => 'array',
            'body' => 'array',
            'sections_json' => 'array',
            'cta_title' => 'array',
            'cta_button' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (self $post): void {
            $slugs = [$post->slug];
            $originalSlug = $post->getOriginal('slug');

            if (is_string($originalSlug) && $originalSlug !== '' && $originalSlug !== $post->slug) {
                $slugs[] = $originalSlug;
            }

            resolve(ContentCacheService::class)->forgetPosts($slugs);
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * @return BelongsTo<PostCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'category_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->latest('published_at')->orderBy('id');
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Services\ContentCacheService;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'slug',
    'template',
    'is_published',
    'title',
    'subtitle',
    'body',
    'sections_json',
    'seo_title',
    'seo_description',
])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'title' => 'array',
            'subtitle' => 'array',
            'body' => 'array',
            'sections_json' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (self $page): void {
            $slugs = [$page->slug];
            $originalSlug = $page->getOriginal('slug');

            if (is_string($originalSlug) && $originalSlug !== '' && $originalSlug !== $page->slug) {
                $slugs[] = $originalSlug;
            }

            resolve(ContentCacheService::class)->forgetPages($slugs);
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Services\CatalogCacheService;
use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'slug',
    'crm_code',
    'hero_image',
    'sort_order',
    'is_active',
    'name',
    'locative',
    'region',
    'tagline',
    'intro',
    'route_advice',
    'places_json',
    'seo_title',
    'seo_description',
])]
class City extends Model
{
    /** @use HasFactory<CityFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'name' => 'array',
            'locative' => 'array',
            'region' => 'array',
            'tagline' => 'array',
            'intro' => 'array',
            'route_advice' => 'array',
            'places_json' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (self $city): void {
            resolve(CatalogCacheService::class)->forgetCities([$city->slug]);
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * @return HasMany<Package, $this>
     */
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    /**
     * @return HasMany<Story, $this>
     */
    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}

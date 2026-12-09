<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AddonCategory;
use App\Models\Concerns\HasTranslations;
use App\Services\CatalogCacheService;
use Database\Factories\AddonServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property AddonCategory $category
 * @property bool $price_is_from
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable([
    'crm_code',
    'vtiger_id',
    'slug',
    'category',
    'city_scope',
    'price_eur',
    'price_is_from',
    'price_unit',
    'is_active',
    'sort_order',
    'synced_at',
    'title',
    'description',
    'note',
])]
class AddonService extends Model
{
    /** @use HasFactory<AddonServiceFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => AddonCategory::class,
            'price_eur' => 'decimal:2',
            'price_is_from' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'synced_at' => 'datetime',
            'title' => 'array',
            'description' => 'array',
            'note' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (self $service): void {
            $slugs = $service->city_scope !== 'all' ? [$service->city_scope] : [];
            resolve(CatalogCacheService::class)->forgetAddonServices($slugs);
        };

        static::saved($clearCache);
        static::deleted($clearCache);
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

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forCity(Builder $query, string $citySlug): void
    {
        $query->whereIn('city_scope', ['all', strtolower(trim($citySlug))]);
    }
}

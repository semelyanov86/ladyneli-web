<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PackageFormat;
use App\Enums\PackageTier;
use App\Models\Concerns\HasTranslations;
use App\Services\CatalogCacheService;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property PackageTier $tier
 * @property PackageFormat $format
 */
#[Fillable([
    'city_id',
    'crm_code',
    'vtiger_id',
    'slug',
    'tier',
    'format',
    'price_eur',
    'weekend_price_eur',
    'price_is_from',
    'processing_days',
    'is_featured',
    'is_active',
    'sort_order',
    'synced_at',
    'title',
    'pitch',
    'description',
    'includes',
    'note',
])]
class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tier' => PackageTier::class,
            'format' => PackageFormat::class,
            'price_eur' => 'decimal:2',
            'weekend_price_eur' => 'decimal:2',
            'price_is_from' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'synced_at' => 'datetime',
            'title' => 'array',
            'pitch' => 'array',
            'description' => 'array',
            'includes' => 'array',
            'note' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (self $package): void {
            $slugs = $package->city instanceof City ? [$package->city->slug] : [];
            resolve(CatalogCacheService::class)->forgetPackages($slugs);
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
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
    protected function featured(Builder $query): void
    {
        $query->where('is_featured', true);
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

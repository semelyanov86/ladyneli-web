<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FaqSource;
use App\Enums\Locale;
use App\Services\CatalogCacheService;
use Carbon\CarbonInterface;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property Locale $locale
 * @property FaqSource $source
 * @property bool $is_active
 * @property int $sort_order
 * @property CarbonInterface|null $synced_at
 */
#[Fillable([
    'crm_code',
    'vtiger_id',
    'locale',
    'category',
    'question',
    'answer',
    'source',
    'is_active',
    'sort_order',
    'synced_at',
])]
class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
            'source' => FaqSource::class,
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (self $faq): void {
            resolve(CatalogCacheService::class)->forgetFaqs($faq->locale);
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
    protected function forLocale(Builder $query, Locale|string $locale): void
    {
        $code = $locale instanceof Locale ? $locale->value : strtolower(trim($locale));
        $query->where('locale', $code);
    }
}

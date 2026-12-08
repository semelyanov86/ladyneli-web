<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Services\SiteSettingsService;
use Carbon\CarbonInterface;
use Database\Factories\SiteSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, string>|null $working_hours
 * @property array<string, string>|null $legal_address
 * @property array<string, string>|null $legal_notice
 * @property array<string, string>|null $social_links
 * @property CarbonInterface|null $last_crm_sync_at
 */
#[Fillable([
    'brand_name',
    'phone',
    'email',
    'whatsapp_url',
    'telegram_url',
    'viber_url',
    'working_hours',
    'legal_name',
    'legal_registration_number',
    'legal_address',
    'legal_notice',
    'social_links',
    'ga4_measurement_id',
    'gtm_id',
    'google_ads_id',
    'last_crm_sync_at',
])]
class SiteSetting extends Model
{
    /** @use HasFactory<SiteSettingFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'working_hours' => 'array',
            'legal_address' => 'array',
            'legal_notice' => 'array',
            'social_links' => 'array',
            'last_crm_sync_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (): void {
            resolve(SiteSettingsService::class)->clearCache();
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }
}

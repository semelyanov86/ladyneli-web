<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'brand_name' => 'Lady Neli',
            'phone' => '+995599000000',
            'email' => 'hello@ladyneli.ge',
            'whatsapp_url' => 'https://wa.me/995599000000',
            'telegram_url' => 'https://t.me/ladyneli_ge',
            'viber_url' => 'viber://chat?number=%2B995599000000',
            'working_hours' => [
                'ru' => 'Пн–Сб, 09:00–20:00 (Тбилиси, UTC+4)',
                'en' => 'Mon–Sat, 09:00–20:00 (Tbilisi, UTC+4)',
                'de' => 'Mo–Sa, 09:00–20:00 (Tiflis, UTC+4)',
                'tr' => 'Pzt–Cmt, 09:00–20:00 (Tiflis, UTC+4)',
                'ka' => 'ორშ–შაბ, 09:00–20:00 (თბილისი, UTC+4)',
                'he' => 'ב׳–ש׳, 09:00–20:00 (טביליסי, UTC+4)',
                'ar' => 'الإثنين–السبت، 09:00–20:00 (تبليسي، UTC+4)',
            ],
            'legal_name' => 'Lady Neli LLC',
            'legal_registration_number' => '400000000',
            'legal_address' => [
                'ru' => 'Тбилиси, Грузия',
                'en' => 'Tbilisi, Georgia',
                'de' => 'Tiflis, Georgien',
                'tr' => 'Tiflis, Gürcistan',
                'ka' => 'თბილისი, საქართველო',
                'he' => 'טביליסי, גאורגיה',
                'ar' => 'تبليسي، جورجيا',
            ],
            'legal_notice' => [
                'ru' => 'Lady Neli LLC — юридическое лицо, зарегистрированное в Доме Юстиции Грузии.',
                'en' => 'Lady Neli LLC is a legal entity registered with the Public Service Hall of Georgia.',
                'de' => 'Lady Neli LLC ist eine im Justizhaus Georgiens eingetragene Gesellschaft.',
                'tr' => 'Lady Neli LLC, Gürcistan Adalet Evi nezdinde kayıtlı tüzel kişiliktir.',
                'ka' => 'Lady Neli LLC — საქართველოს იუსტიციის სახლში რეგისტრირებული იურიდიული პირი.',
                'he' => 'Lady Neli LLC היא חברה הרשומה כחוק בבית המשפט הציבורי של גאורגיה.',
                'ar' => 'Lady Neli LLC شركة مسجلة رسمياً في دار العدل في جورجيا.',
            ],
            'social_links' => [
                'instagram' => 'https://instagram.com/ladyneli.ge',
                'facebook' => 'https://facebook.com/ladyneli.ge',
            ],
            'ga4_measurement_id' => null,
            'gtm_id' => null,
            'google_ads_id' => null,
            'last_crm_sync_at' => null,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Data\Vtiger\CatalogSyncResultData;
use App\Data\Vtiger\VtigerFaqData;
use App\Data\Vtiger\VtigerProductData;
use App\Data\Vtiger\VtigerServiceData;
use App\Enums\AddonCategory;
use App\Enums\FaqSource;
use App\Enums\PackageFormat;
use App\Enums\PackageTier;
use App\Models\AddonService;
use App\Models\City;
use App\Models\Faq;
use App\Models\Package;
use App\Models\SiteSetting;
use App\Services\CatalogCacheService;
use App\Services\SiteSettingsService;
use App\Services\Vtiger\VtigerClient;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static CatalogSyncResultData run()
 */
class SyncCrmCatalogAction
{
    use AsAction;

    private const string PRODUCTS_VTQL = "SELECT id, productname, productcategory, unit_price, discontinued, description, ln_web_code, ln_publish_web, ln_city, ln_package_tier, ln_price_is_from, ln_weekend_price, ln_processing_days, ln_sort_order FROM Products WHERE ln_publish_web = '1' AND discontinued = '1'";

    private const string SERVICES_VTQL = "SELECT id, servicename, servicecategory, unit_price, discontinued, description, ln_web_code, ln_publish_web, ln_city, ln_price_is_from, ln_price_unit, ln_sort_order FROM Services WHERE ln_publish_web = '1' AND discontinued = '1'";

    private const string FAQS_VTQL = "SELECT id, question, faq_answer, faqcategories, faqstatus, ln_web_code, ln_publish_web, ln_language, ln_sort_order FROM Faq WHERE ln_publish_web = '1' AND faqstatus = 'Published'";

    public function __construct(
        private readonly VtigerClient $client,
        private readonly CatalogCacheService $catalogCache,
        private readonly SiteSettingsService $siteSettings,
    ) {}

    public function handle(): CatalogSyncResultData
    {
        if (! $this->client->isEnabled()) {
            return new CatalogSyncResultData(
                synced: false,
                skippedReason: 'Vtiger integration is disabled (VTIGER_ENABLED=false).',
            );
        }

        // Fetch all remote records before mutating local DB so any CRM error preserves the local mirror intact.
        $products = $this->fetchProducts();
        $services = $this->fetchServices();
        $faqs = $this->fetchFaqs();

        $now = now();

        /** @var CatalogSyncResultData $result */
        $result = DB::transaction(function () use ($products, $services, $faqs, $now): CatalogSyncResultData {
            [$packagesUpdated, $packagesCreated, $packagesDeactivated] = $this->syncPackages($products, $now);
            [$servicesUpdated, $servicesCreated, $servicesDeactivated] = $this->syncServices($services, $now);
            [$faqsCreated, $faqsUpdated, $faqsDeactivated] = $this->syncFaqs($faqs, $now);

            $this->touchLastSyncTimestamp($now);

            return new CatalogSyncResultData(
                synced: true,
                packagesUpdated: $packagesUpdated,
                packagesCreated: $packagesCreated,
                packagesDeactivated: $packagesDeactivated,
                servicesUpdated: $servicesUpdated,
                servicesCreated: $servicesCreated,
                servicesDeactivated: $servicesDeactivated,
                faqsCreated: $faqsCreated,
                faqsUpdated: $faqsUpdated,
                faqsDeactivated: $faqsDeactivated,
                syncedAt: $now,
            );
        });

        $this->catalogCache->forgetAllCatalog();
        $this->siteSettings->clearCache();

        return $result;
    }

    /**
     * @return list<VtigerProductData>
     */
    private function fetchProducts(): array
    {
        $items = [];

        foreach ($this->client->queryAll(self::PRODUCTS_VTQL) as $row) {
            $dto = VtigerProductData::fromVtigerRecord($row);

            if ($dto instanceof VtigerProductData && $dto->isActive) {
                $items[] = $dto;
            }
        }

        return $items;
    }

    /**
     * @return list<VtigerServiceData>
     */
    private function fetchServices(): array
    {
        $items = [];

        foreach ($this->client->queryAll(self::SERVICES_VTQL) as $row) {
            $dto = VtigerServiceData::fromVtigerRecord($row);

            if ($dto instanceof VtigerServiceData && $dto->isActive) {
                $items[] = $dto;
            }
        }

        return $items;
    }

    /**
     * @return list<VtigerFaqData>
     */
    private function fetchFaqs(): array
    {
        $items = [];

        foreach ($this->client->queryAll(self::FAQS_VTQL) as $row) {
            $dto = VtigerFaqData::fromVtigerRecord($row);

            if ($dto instanceof VtigerFaqData && $dto->publishWeb) {
                $items[] = $dto;
            }
        }

        return $items;
    }

    /**
     * @param  list<VtigerProductData>  $products
     * @return array{0: int, 1: int, 2: int}
     */
    private function syncPackages(array $products, CarbonInterface $now): array
    {
        $updated = 0;
        $created = 0;
        $seenCodes = [];

        $cityIdsByKey = $this->cityIdMap();

        foreach ($products as $product) {
            $seenCodes[] = $product->crmCode;
            $existing = Package::query()->where('crm_code', $product->crmCode)->first();

            if ($existing instanceof Package) {
                // Never overwrite 7-language marketing translations (title, pitch, description, includes, note).
                $existing->update([
                    'vtiger_id' => $product->vtigerId,
                    'price_eur' => $product->priceEur,
                    'weekend_price_eur' => $product->weekendPriceEur,
                    'price_is_from' => $product->priceIsFrom,
                    'processing_days' => $product->processingDays,
                    'is_active' => true,
                    'sort_order' => $product->sortOrder,
                    'synced_at' => $now,
                ]);
                $updated++;

                continue;
            }

            $tier = $product->tier ?? PackageTier::Custom;
            $cityKey = $product->city !== null ? strtolower(trim($product->city)) : '';

            Package::query()->create([
                'city_id' => $cityIdsByKey[$cityKey] ?? null,
                'crm_code' => $product->crmCode,
                'vtiger_id' => $product->vtigerId,
                'slug' => $this->uniquePackageSlug($product->crmCode),
                'tier' => $tier,
                'format' => $this->inferFormatFromTier($tier),
                'price_eur' => $product->priceEur,
                'weekend_price_eur' => $product->weekendPriceEur,
                'price_is_from' => $product->priceIsFrom,
                'processing_days' => $product->processingDays,
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => $product->sortOrder,
                'synced_at' => $now,
                'title' => [
                    'ru' => $product->name,
                    'en' => $product->name,
                ],
                'description' => $product->description !== null
                    ? ['ru' => $product->description]
                    : null,
            ]);
            $created++;
        }

        $deactivateQuery = Package::query()->where('is_active', true);

        if ($seenCodes !== []) {
            $deactivateQuery->whereNotIn('crm_code', $seenCodes);
        }

        $deactivated = $deactivateQuery->update([
            'is_active' => false,
            'synced_at' => $now,
        ]);

        return [$updated, $created, $deactivated];
    }

    /**
     * @param  list<VtigerServiceData>  $services
     * @return array{0: int, 1: int, 2: int}
     */
    private function syncServices(array $services, CarbonInterface $now): array
    {
        $updated = 0;
        $created = 0;
        $seenCodes = [];

        foreach ($services as $service) {
            $seenCodes[] = $service->crmCode;
            $existing = AddonService::query()->where('crm_code', $service->crmCode)->first();

            if ($existing instanceof AddonService) {
                // Never overwrite 7-language marketing translations (title, description, note).
                $existing->update([
                    'vtiger_id' => $service->vtigerId,
                    'category' => $service->category ?? $existing->category,
                    'city_scope' => $service->cityScope,
                    'price_eur' => $service->priceEur,
                    'price_is_from' => $service->priceIsFrom,
                    'price_unit' => $service->priceUnit,
                    'is_active' => true,
                    'sort_order' => $service->sortOrder,
                    'synced_at' => $now,
                ]);
                $updated++;

                continue;
            }

            AddonService::query()->create([
                'crm_code' => $service->crmCode,
                'vtiger_id' => $service->vtigerId,
                'slug' => $this->uniqueAddonSlug($service->crmCode),
                'category' => $service->category ?? AddonCategory::Documents,
                'city_scope' => $service->cityScope,
                'price_eur' => $service->priceEur,
                'price_is_from' => $service->priceIsFrom,
                'price_unit' => $service->priceUnit,
                'is_active' => true,
                'sort_order' => $service->sortOrder,
                'synced_at' => $now,
                'title' => [
                    'ru' => $service->name,
                    'en' => $service->name,
                ],
                'description' => $service->description !== null
                    ? ['ru' => $service->description]
                    : null,
            ]);
            $created++;
        }

        $deactivateQuery = AddonService::query()->where('is_active', true);

        if ($seenCodes !== []) {
            $deactivateQuery->whereNotIn('crm_code', $seenCodes);
        }

        $deactivated = $deactivateQuery->update([
            'is_active' => false,
            'synced_at' => $now,
        ]);

        return [$updated, $created, $deactivated];
    }

    /**
     * @param  list<VtigerFaqData>  $faqs
     * @return array{0: int, 1: int, 2: int}
     */
    private function syncFaqs(array $faqs, CarbonInterface $now): array
    {
        $created = 0;
        $updated = 0;
        $seenKeys = [];

        foreach ($faqs as $faq) {
            $key = $faq->crmCode.'|'.$faq->locale->value;
            $seenKeys[$key] = true;

            $existing = Faq::query()
                ->where('crm_code', $faq->crmCode)
                ->where('locale', $faq->locale->value)
                ->first();

            if ($existing instanceof Faq) {
                $existing->update([
                    'vtiger_id' => $faq->vtigerId,
                    'category' => $faq->category,
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                    'source' => FaqSource::Crm,
                    'is_active' => true,
                    'sort_order' => $faq->sortOrder,
                    'synced_at' => $now,
                ]);
                $updated++;

                continue;
            }

            Faq::query()->create([
                'crm_code' => $faq->crmCode,
                'vtiger_id' => $faq->vtigerId,
                'locale' => $faq->locale,
                'category' => $faq->category,
                'question' => $faq->question,
                'answer' => $faq->answer,
                'source' => FaqSource::Crm,
                'is_active' => true,
                'sort_order' => $faq->sortOrder,
                'synced_at' => $now,
            ]);
            $created++;
        }

        $deactivated = 0;
        $activeCrmFaqs = Faq::query()
            ->where('source', FaqSource::Crm->value)
            ->where('is_active', true)
            ->get();

        foreach ($activeCrmFaqs as $activeFaq) {
            $code = is_string($activeFaq->crm_code) ? $activeFaq->crm_code : '';
            $key = $code.'|'.$activeFaq->locale->value;

            if ($code === '' || ! isset($seenKeys[$key])) {
                $activeFaq->update([
                    'is_active' => false,
                    'synced_at' => $now,
                ]);
                $deactivated++;
            }
        }

        return [$created, $updated, $deactivated];
    }

    private function touchLastSyncTimestamp(CarbonInterface $now): void
    {
        $settings = SiteSetting::query()->first();

        if ($settings instanceof SiteSetting) {
            $settings->update(['last_crm_sync_at' => $now]);

            return;
        }

        SiteSetting::query()->create([
            'brand_name' => 'Lady Neli',
            'legal_name' => 'Lady Neli LLC',
            'last_crm_sync_at' => $now,
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function cityIdMap(): array
    {
        $map = [];

        foreach (City::query()->get(['id', 'slug', 'crm_code']) as $city) {
            $map[strtolower(trim($city->slug))] = $city->id;

            if (is_string($city->crm_code) && trim($city->crm_code) !== '') {
                $map[strtolower(trim($city->crm_code))] = $city->id;
            }
        }

        return $map;
    }

    private function inferFormatFromTier(PackageTier $tier): PackageFormat
    {
        return match ($tier) {
            PackageTier::LegalMinimum => PackageFormat::Registration,
            PackageTier::ClassicForTwo => PackageFormat::Ceremony,
            default => PackageFormat::WeddingDay,
        };
    }

    private function uniquePackageSlug(string $crmCode): string
    {
        $base = Str::slug($crmCode);

        if ($base === '') {
            $base = 'package';
        }

        $slug = $base;
        $suffix = 2;

        while (Package::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function uniqueAddonSlug(string $crmCode): string
    {
        $base = Str::slug($crmCode);

        if ($base === '') {
            $base = 'service';
        }

        $slug = $base;
        $suffix = 2;

        while (AddonService::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}

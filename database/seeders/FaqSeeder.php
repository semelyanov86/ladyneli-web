<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\FaqSource;
use App\Enums\Locale;
use App\Models\Faq;
use Database\Seeders\Concerns\LoadsSeedData;
use Illuminate\Database\Seeder;
use RuntimeException;

class FaqSeeder extends Seeder
{
    use LoadsSeedData;

    /**
     * Seed core CRM-linked FAQs across all 7 languages idempotently.
     */
    public function run(): void
    {
        foreach ($this->loadSeedList('faqs.json') as $faqData) {
            $crmCode = is_string($faqData['crm_code'] ?? null) ? $faqData['crm_code'] : '';
            $category = is_string($faqData['category'] ?? null) ? $faqData['category'] : '';
            $sourceValue = is_string($faqData['source'] ?? null) ? $faqData['source'] : FaqSource::Local->value;
            $sortOrder = is_int($faqData['sort_order'] ?? null) ? $faqData['sort_order'] : 0;
            $translations = is_array($faqData['translations'] ?? null) ? $faqData['translations'] : [];

            if ($crmCode === '' || $category === '' || $translations === []) {
                throw new RuntimeException('FAQ seed item is missing crm_code, category, or translations.');
            }

            $source = FaqSource::from($sourceValue);

            foreach (Locale::cases() as $locale) {
                $entry = $translations[$locale->value] ?? null;

                if (! is_array($entry)) {
                    throw new RuntimeException(sprintf('FAQ "%s" is missing "%s" translation.', $crmCode, $locale->value));
                }

                $question = is_string($entry['question'] ?? null) ? $entry['question'] : '';
                $answer = is_string($entry['answer'] ?? null) ? $entry['answer'] : '';

                if ($question === '' || $answer === '') {
                    throw new RuntimeException(sprintf('FAQ "%s" (%s) has empty question or answer.', $crmCode, $locale->value));
                }

                Faq::query()->firstOrCreate(
                    [
                        'crm_code' => $crmCode,
                        'locale' => $locale->value,
                    ],
                    [
                        'category' => $category,
                        'question' => $question,
                        'answer' => $answer,
                        'source' => $source,
                        'is_active' => true,
                        'sort_order' => $sortOrder,
                    ],
                );
            }
        }
    }
}

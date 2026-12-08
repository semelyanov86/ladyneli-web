<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Vtiger\VtigerClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Description('Verify Vtiger CRM API authentication and describe access for Leads, Products, Services, and Faq.')]
#[Signature('crm:healthcheck')]
class CrmHealthcheckCommand extends Command
{
    /**
     * @var array<string, list<string>>
     */
    private const array REQUIRED_FIELDS = [
        'Leads' => ['lastname', 'leadsource', 'ln_external_lead_id', 'ln_call_id', 'ln_consent_analytics', 'ln_consent_marketing'],
        'Products' => ['productname', 'unit_price', 'discontinued', 'ln_web_code', 'ln_publish_web'],
        'Services' => ['servicename', 'unit_price', 'discontinued', 'ln_web_code', 'ln_publish_web'],
        'Faq' => ['question', 'faq_answer', 'faqcategories', 'faqstatus', 'ln_web_code', 'ln_publish_web', 'ln_language'],
    ];

    public function handle(VtigerClient $client): int
    {
        if (! $client->isEnabled()) {
            $this->components->error('Vtiger integration is disabled (VTIGER_ENABLED=false).');

            return self::FAILURE;
        }

        if (! $client->isConfigured()) {
            $this->components->error('Vtiger API credentials are not configured (check VTIGER_API_URL, VTIGER_API_USER, VTIGER_API_ACCESS_KEY).');

            return self::FAILURE;
        }

        $rows = [];
        $hasFailure = false;

        foreach (self::REQUIRED_FIELDS as $module => $expectedFields) {
            try {
                $description = $client->describe($module);
                $fieldNames = $this->extractFieldNames($description);
                $missingFields = array_values(array_diff($expectedFields, $fieldNames));

                if ($missingFields !== []) {
                    $hasFailure = true;
                    $rows[] = [$module, 'FAIL', (string) count($fieldNames), 'Missing: '.implode(', ', $missingFields)];
                } else {
                    $rows[] = [$module, 'OK', (string) count($fieldNames), 'All required fields present'];
                }
            } catch (Throwable $exception) {
                $hasFailure = true;
                $rows[] = [$module, 'ERROR', '0', $exception->getMessage()];
            }
        }

        $this->table(['Module', 'Status', 'Fields', 'Details'], $rows);

        if ($hasFailure) {
            $this->components->error('Vtiger CRM healthcheck failed.');

            return self::FAILURE;
        }

        $this->components->info('Vtiger CRM healthcheck passed for Leads, Products, Services, and Faq.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $description
     * @return list<string>
     */
    private function extractFieldNames(array $description): array
    {
        $fields = $description['fields'] ?? null;

        if (! is_array($fields)) {
            return [];
        }

        $names = [];

        foreach ($fields as $field) {
            if (is_array($field) && is_string($field['name'] ?? null)) {
                $names[] = $field['name'];
            }
        }

        return $names;
    }
}

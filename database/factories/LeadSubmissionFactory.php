<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CrmSyncStatus;
use App\Enums\LeadFormId;
use App\Enums\Locale;
use App\Models\LeadSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LeadSubmission>
 */
class LeadSubmissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'external_lead_id' => 'site_'.now()->format('Ymd').'_'.Str::lower(Str::random(10)),
            'form_id' => fake()->randomElement(LeadFormId::cases()),
            'locale' => fake()->randomElement(Locale::cases()),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->safeEmail(),
            'phone' => '+49170'.fake()->numerify('#######'),
            'contact_channel' => fake()->randomElement(['WhatsApp', 'Telegram', 'Viber', 'Phone', 'Email']),
            'city' => fake()->randomElement(['Tbilisi', 'Batumi', 'Kutaisi', 'Undecided']),
            'package_tier' => fake()->randomElement(['Legal Minimum', 'Classic for Two', 'Intimate Celebration', 'Premium Turnkey', 'Custom']),
            'desired_date' => now()->addMonths(3)->toDateString(),
            'desired_date_note' => 'Flexible +/- 5 days',
            'partner1_citizenship' => 'Israel',
            'partner2_citizenship' => 'Germany',
            'legalization_country' => 'Israel',
            'message' => fake()->sentence(),
            'inquiry_topics' => ['personal-plan'],
            'form_payload' => [
                'marriage1' => 'no',
                'marriage2' => 'no',
            ],
            'attribution' => [
                'utm_source' => 'google',
                'utm_medium' => 'cpc',
                'landing_page' => '/ru/',
            ],
            'consent_analytics' => true,
            'consent_marketing' => true,
            'lead_source' => 'Website Form',
            'crm_status' => CrmSyncStatus::Pending,
            'vtiger_lead_id' => null,
            'crm_attempts' => 0,
            'crm_synced_at' => null,
            'crm_last_error' => null,
            'ip_hash' => hash('sha256', fake()->ipv4()),
        ];
    }

    public function synced(): static
    {
        return $this->state(fn (array $attributes): array => [
            'crm_status' => CrmSyncStatus::Synced,
            'vtiger_lead_id' => '10x'.fake()->numberBetween(100, 9999),
            'crm_attempts' => 1,
            'crm_synced_at' => now(),
            'crm_last_error' => null,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'crm_status' => CrmSyncStatus::Failed,
            'crm_attempts' => 3,
            'crm_last_error' => 'CRM connection timed out.',
        ]);
    }
}

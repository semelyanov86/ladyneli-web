<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CrmSyncStatus;
use App\Enums\LeadFormId;
use App\Enums\Locale;
use Carbon\CarbonInterface;
use Database\Factories\LeadSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property LeadFormId $form_id
 * @property Locale $locale
 * @property CarbonInterface|null $desired_date
 * @property list<string|array<string, mixed>>|null $inquiry_topics
 * @property array<string, mixed>|null $form_payload
 * @property array<string, mixed>|null $attribution
 * @property bool $consent_analytics
 * @property bool $consent_marketing
 * @property CrmSyncStatus $crm_status
 * @property int $crm_attempts
 * @property CarbonInterface|null $crm_synced_at
 */
#[Fillable([
    'external_lead_id',
    'form_id',
    'locale',
    'first_name',
    'last_name',
    'email',
    'phone',
    'contact_channel',
    'city',
    'package_tier',
    'desired_date',
    'desired_date_note',
    'partner1_citizenship',
    'partner2_citizenship',
    'legalization_country',
    'message',
    'inquiry_topics',
    'form_payload',
    'attribution',
    'consent_analytics',
    'consent_marketing',
    'lead_source',
    'crm_status',
    'vtiger_lead_id',
    'crm_attempts',
    'crm_synced_at',
    'crm_last_error',
    'ip_hash',
])]
class LeadSubmission extends Model
{
    /** @use HasFactory<LeadSubmissionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'form_id' => LeadFormId::class,
            'locale' => Locale::class,
            'desired_date' => 'date',
            'inquiry_topics' => 'array',
            'form_payload' => 'array',
            'attribution' => 'array',
            'consent_analytics' => 'boolean',
            'consent_marketing' => 'boolean',
            'crm_status' => CrmSyncStatus::class,
            'crm_attempts' => 'integer',
            'crm_synced_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pendingSync(Builder $query): void
    {
        $query->where('crm_status', CrmSyncStatus::Pending->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function failedSync(Builder $query): void
    {
        $query->where('crm_status', CrmSyncStatus::Failed->value);
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\CrmSyncStatus;
use App\Filament\Resources\LeadSubmissions\LeadSubmissionResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\CrmSyncHelper;
use App\Models\LeadSubmission;
use App\Models\Post;
use App\Services\SiteSettingsService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseStatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseStatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    public function syncCrmCatalog(): void
    {
        CrmSyncHelper::executeCatalogSync();
    }

    protected function getStats(): array
    {
        $leadsLast7Days = LeadSubmission::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $totalLeads = LeadSubmission::query()->count();

        $failedLeads = LeadSubmission::query()->failedSync()->count();
        $pendingLeads = LeadSubmission::query()->pendingSync()->count();

        $publishedPosts = Post::query()->published()->count();
        $totalPosts = Post::query()->count();

        $lastCrmSyncAt = resolve(SiteSettingsService::class)->lastCrmSyncAt();
        $vtigerEnabled = (bool) config('vtiger.enabled', false);

        return [
            Stat::make('Заявки за 7 дней', (string) $leadsLast7Days)
                ->description("Всего заявок в базе: {$totalLeads}")
                ->descriptionIcon(Heroicon::OutlinedInboxArrowDown)
                ->color('primary')
                ->url(LeadSubmissionResource::getUrl('index')),

            Stat::make('Ошибки синка CRM', (string) $failedLeads)
                ->description($pendingLeads > 0 ? "Ожидают отправки: {$pendingLeads}" : 'Все активные заявки обработаны')
                ->descriptionIcon($failedLeads > 0 ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckCircle)
                ->color($failedLeads > 0 ? 'danger' : 'success')
                ->url(LeadSubmissionResource::getUrl('index', [
                    'filters' => [
                        'crm_status' => ['value' => CrmSyncStatus::Failed->value],
                    ],
                ])),

            Stat::make('Опубликованные статьи', "{$publishedPosts} / {$totalPosts}")
                ->description('Материалы экспертного блога')
                ->descriptionIcon(Heroicon::OutlinedNewspaper)
                ->color('info')
                ->url(PostResource::getUrl('index')),

            Stat::make(
                'Синхронизация каталога CRM',
                $lastCrmSyncAt !== null
                    ? $lastCrmSyncAt->format('d.m.Y H:i')
                    : ($vtigerEnabled ? 'Ещё не выполнялась' : 'CRM отключена'),
            )
                ->description($vtigerEnabled ? 'Нажмите, чтобы синхронизировать с CRM' : 'Локальный режим · нажмите для сброса кэша')
                ->descriptionIcon(Heroicon::OutlinedArrowPath)
                ->color($lastCrmSyncAt !== null ? 'success' : 'gray')
                ->extraAttributes([
                    'class' => 'cursor-pointer',
                    'wire:click' => 'syncCrmCatalog',
                ]),
        ];
    }
}

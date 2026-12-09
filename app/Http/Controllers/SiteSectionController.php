<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Services\ContentCacheService;
use Illuminate\Contracts\View\View;

final class SiteSectionController extends Controller
{
    public function __construct(
        private readonly ContentCacheService $contentCache,
    ) {}

    public function documents(string $locale): View
    {
        $page = $this->contentCache->publishedPageBySlug('documents-overview');

        return $this->renderInfoView(
            Locale::fromString($locale),
            $page?->getTranslation('title', $locale) ?? (string) __('nav.items.documents'),
            $page?->getTranslation('subtitle', $locale) ?? (string) __('forms.f01.intro'),
            $page?->getTranslation('body', $locale) ?? '',
        );
    }

    public function blogIndex(string $locale): View
    {
        return view('pages.section-preview', [
            'heading' => (string) __('nav.items.blog'),
            'lead' => (string) __('home.blog.lead'),
            'packages' => null,
            'addonServices' => null,
            'posts' => $this->contentCache->publishedPosts(),
            'bodyHtml' => '',
        ]);
    }

    public function blogShow(string $locale, string $slug): View
    {
        $post = $this->contentCache->publishedPostBySlug($slug);

        if ($post === null) {
            abort(404);
        }

        return $this->renderInfoView(
            Locale::fromString($locale),
            $post->getTranslation('title', $locale) ?? $post->slug,
            $post->getTranslation('lead', $locale) ?? '',
            $post->getTranslation('body', $locale) ?? '',
        );
    }

    public function credits(string $locale): View
    {
        $creditsPath = public_path('assets/img/credits.json');
        /** @var list<array<string, mixed>> $credits */
        $credits = [];

        if (is_file($creditsPath)) {
            $decoded = json_decode((string) file_get_contents($creditsPath), true);
            $photos = is_array($decoded) ? ($decoded['photos'] ?? []) : [];

            if (is_array($photos)) {
                foreach ($photos as $entry) {
                    if (is_array($entry)) {
                        /** @var array<string, mixed> $entry */
                        $credits[] = $entry;
                    }
                }
            }
        }

        return view('pages.photo-credits', [
            'credits' => $credits,
        ]);
    }

    private function renderInfoView(Locale $locale, string $heading, string $lead, string $bodyHtml): View
    {
        return view('pages.section-preview', [
            'heading' => $heading,
            'lead' => $lead,
            'packages' => null,
            'addonServices' => null,
            'posts' => null,
            'bodyHtml' => $bodyHtml,
            'localeCode' => $locale->value,
        ]);
    }
}

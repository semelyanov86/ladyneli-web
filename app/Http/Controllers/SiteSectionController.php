<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Services\CatalogCacheService;
use App\Services\ContentCacheService;
use Illuminate\Contracts\View\View;

final class SiteSectionController extends Controller
{
    public function __construct(
        private readonly CatalogCacheService $catalogCache,
        private readonly ContentCacheService $contentCache,
    ) {}

    public function documents(string $locale): View
    {
        $page = $this->contentCache->publishedPageBySlug('documents-overview');

        return $this->renderInfoView(
            Locale::fromString($locale),
            $page?->getTranslation('title', $locale) ?? (string) __('nav.items.documents'),
            $page?->getTranslation('lead', $locale) ?? (string) __('forms.f01.intro'),
            $page?->getTranslation('body', $locale) ?? '',
        );
    }

    public function guide(string $locale): View
    {
        $page = $this->contentCache->publishedPageBySlug('guide');

        return $this->renderInfoView(
            Locale::fromString($locale),
            $page?->getTranslation('title', $locale) ?? (string) __('nav.items.guide'),
            $page?->getTranslation('lead', $locale) ?? '',
            $page?->getTranslation('body', $locale) ?? '',
        );
    }

    public function packages(string $locale): View
    {
        return view('pages.section-preview', [
            'heading' => (string) __('nav.items.packages'),
            'lead' => (string) __('home.cities_packages.lead'),
            'packages' => $this->catalogCache->activePackages(),
            'addonServices' => null,
            'posts' => null,
            'bodyHtml' => '',
        ]);
    }

    public function services(string $locale): View
    {
        return view('pages.section-preview', [
            'heading' => (string) __('nav.items.services'),
            'lead' => (string) __('home.addons.lead'),
            'packages' => null,
            'addonServices' => $this->catalogCache->activeAddonServices(),
            'posts' => null,
            'bodyHtml' => '',
        ]);
    }

    public function city(string $locale, string $slug): View
    {
        $city = $this->catalogCache->activeCities()->firstWhere('slug', strtolower($slug));

        if ($city === null) {
            abort(404);
        }

        return view('pages.section-preview', [
            'heading' => $city->getTranslation('name', $locale) ?? ucfirst($slug),
            'lead' => $city->getTranslation('intro', $locale) ?? '',
            'packages' => $this->catalogCache->activePackages($city->slug),
            'addonServices' => null,
            'posts' => null,
            'bodyHtml' => '',
        ]);
    }

    public function about(string $locale): View
    {
        $page = $this->contentCache->publishedPageBySlug('about');

        return $this->renderInfoView(
            Locale::fromString($locale),
            $page?->getTranslation('title', $locale) ?? (string) __('nav.items.about'),
            $page?->getTranslation('lead', $locale) ?? (string) __('home.team.lead'),
            $page?->getTranslation('body', $locale) ?? '',
        );
    }

    public function stories(string $locale): View
    {
        $stories = $this->contentCache->publishedStories();

        return view('pages.section-preview', [
            'heading' => (string) __('nav.items.stories'),
            'lead' => (string) __('site.sections.stories'),
            'packages' => null,
            'addonServices' => null,
            'posts' => null,
            'stories' => $stories,
            'bodyHtml' => '',
        ]);
    }

    public function contacts(string $locale): View
    {
        return $this->renderInfoView(
            Locale::fromString($locale),
            (string) __('nav.items.contacts'),
            (string) __('footer.tagline'),
            '',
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

    public function privacy(string $locale): View
    {
        $page = $this->contentCache->publishedPageBySlug('privacy');

        return $this->renderInfoView(
            Locale::fromString($locale),
            $page?->getTranslation('title', $locale) ?? (string) __('footer.links.privacy'),
            $page?->getTranslation('lead', $locale) ?? '',
            $page?->getTranslation('body', $locale) ?? '',
        );
    }

    public function terms(string $locale): View
    {
        $page = $this->contentCache->publishedPageBySlug('terms');

        return $this->renderInfoView(
            Locale::fromString($locale),
            $page?->getTranslation('title', $locale) ?? (string) __('footer.links.terms'),
            $page?->getTranslation('lead', $locale) ?? '',
            $page?->getTranslation('body', $locale) ?? '',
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

    public function page(string $locale, string $slug): View
    {
        $page = $this->contentCache->publishedPageBySlug($slug);

        if ($page === null) {
            abort(404);
        }

        return $this->renderInfoView(
            Locale::fromString($locale),
            $page->getTranslation('title', $locale) ?? $page->slug,
            $page->getTranslation('lead', $locale) ?? '',
            $page->getTranslation('body', $locale) ?? '',
        );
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

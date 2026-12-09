<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\Page;
use App\Services\ContentCacheService;
use Illuminate\Contracts\View\View;

final class CmsPageController extends Controller
{
    public function __construct(
        private readonly ContentCacheService $contentCache,
    ) {}

    public function show(string $locale, string $slug): View
    {
        $page = $this->contentCache->publishedPageBySlug($slug);

        if (! $page instanceof Page) {
            abort(404);
        }

        return $this->renderPage(Locale::fromString($locale), $page);
    }

    public function privacy(string $locale): View
    {
        return $this->show($locale, 'privacy');
    }

    public function terms(string $locale): View
    {
        return $this->show($locale, 'terms');
    }

    private function renderPage(Locale $currentLocale, Page $page): View
    {
        /** @var list<array{id: string, heading: string, items: list<string>}> $sections */
        $sections = [];

        foreach ($page->getTranslationData('sections_json', $currentLocale) as $index => $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $id = is_string($entry['id'] ?? null) && trim($entry['id']) !== ''
                ? trim($entry['id'])
                : 'section-'.((int) $index + 1);
            $heading = is_string($entry['heading'] ?? null) ? trim($entry['heading']) : '';
            $rawItems = is_array($entry['items'] ?? null) ? $entry['items'] : [];

            /** @var list<string> $items */
            $items = [];
            foreach ($rawItems as $item) {
                if (is_string($item) && trim($item) !== '') {
                    $items[] = trim($item);
                }
            }

            if ($heading !== '') {
                $sections[] = [
                    'id' => $id,
                    'heading' => $heading,
                    'items' => $items,
                ];
            }
        }

        $relatedPages = $this->contentCache
            ->publishedPages()
            ->filter(static fn (Page $candidate): bool => $candidate->slug !== $page->slug && ! in_array($candidate->slug, ['about', 'guide'], true))
            ->values();

        return view('pages.cms-page', [
            'page' => $page,
            'sections' => $sections,
            'relatedPages' => $relatedPages,
        ]);
    }
}

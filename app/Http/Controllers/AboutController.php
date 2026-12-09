<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\Page;
use App\Services\ContentCacheService;
use Illuminate\Contracts\View\View;

final class AboutController extends Controller
{
    public function __construct(
        private readonly ContentCacheService $contentCache,
    ) {}

    public function __invoke(string $locale): View
    {
        $currentLocale = Locale::fromString($locale);
        $page = $this->contentCache->publishedPageBySlug('about');
        $teamMembers = $this->contentCache->publishedTeamMembers();

        /** @var list<array{id: string, heading: string, items: list<string>}> $sections */
        $sections = [];

        if ($page instanceof Page) {
            foreach ($page->getTranslationData('sections_json', $currentLocale) as $entry) {
                if (! is_array($entry)) {
                    continue;
                }

                $id = is_string($entry['id'] ?? null) ? trim($entry['id']) : '';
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
        }

        return view('pages.about', [
            'page' => $page,
            'sections' => $sections,
            'teamMembers' => $teamMembers,
        ]);
    }
}

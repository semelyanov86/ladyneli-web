<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Enums\PostTargetForm;
use App\Models\Post;
use App\Models\PostCategory;
use App\Services\ContentCacheService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

final class BlogController extends Controller
{
    private const int PER_PAGE = 9;

    public function __construct(
        private readonly ContentCacheService $contentCache,
    ) {}

    public function index(Request $request, string $locale): View
    {
        $currentLocale = Locale::fromString($locale);
        $categories = $this->contentCache->postCategories();
        $allPosts = $this->contentCache->publishedPosts();

        $rawCategory = strtolower(trim((string) $request->query('category', '')));
        /** @var PostCategory|null $activeCategory */
        $activeCategory = $rawCategory !== ''
            ? $categories->first(static fn (PostCategory $cat): bool => $cat->slug === $rawCategory)
            : null;

        /** @var array<int, int> $categoryCounts */
        $categoryCounts = [];

        foreach ($allPosts as $post) {
            $categoryCounts[$post->category_id] = ($categoryCounts[$post->category_id] ?? 0) + 1;
        }

        $filteredPosts = $activeCategory instanceof PostCategory
            ? $allPosts->filter(static fn (Post $post): bool => $post->category_id === $activeCategory->id)->values()
            : $allPosts->values();

        $page = max(1, (int) $request->query('page', '1'));
        $total = $filteredPosts->count();
        $slice = $filteredPosts->forPage($page, self::PER_PAGE)->values();

        $paginator = new LengthAwarePaginator(
            items: $slice,
            total: $total,
            perPage: self::PER_PAGE,
            currentPage: $page,
            options: [
                'path' => route('localized.blog.index', ['locale' => $currentLocale->value]),
                'query' => $activeCategory instanceof PostCategory ? ['category' => $activeCategory->slug] : [],
            ],
        );

        return view('pages.blog.index', [
            'categories' => $categories,
            'categoryCounts' => $categoryCounts,
            'activeCategory' => $activeCategory,
            'totalPostsCount' => $allPosts->count(),
            'filteredCount' => $total,
            'posts' => $paginator,
        ]);
    }

    public function show(string $locale, string $slug): View
    {
        $currentLocale = Locale::fromString($locale);
        $post = $this->contentCache->publishedPostBySlug($slug);

        if (! $post instanceof Post) {
            abort(404);
        }

        $sections = $this->extractSections($post, $currentLocale);
        $cta = $this->buildContextualCta($post, $currentLocale);

        $allPosts = $this->contentCache->publishedPosts();
        $sameCategory = $allPosts
            ->filter(static fn (Post $candidate): bool => $candidate->id !== $post->id && $candidate->category_id === $post->category_id);
        $otherPosts = $allPosts
            ->filter(static fn (Post $candidate): bool => $candidate->id !== $post->id && $candidate->category_id !== $post->category_id);

        $relatedPosts = $sameCategory->concat($otherPosts)->take(3)->values();

        return view('pages.blog.show', [
            'post' => $post,
            'sections' => $sections,
            'cta' => $cta,
            'relatedPosts' => $relatedPosts,
        ]);
    }

    /**
     * @return list<array{id: string, heading: string, html: string, anchors: list<string>}>
     */
    private function extractSections(Post $post, Locale $locale): array
    {
        $raw = $post->getTranslationData('sections_json', $locale);

        if ($raw === []) {
            return [];
        }

        /** @var list<array{id: string, heading: string, html: string, anchors: list<string>}> $sections */
        $sections = [];

        foreach ($raw as $index => $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $id = is_string($entry['id'] ?? null) && trim($entry['id']) !== ''
                ? trim($entry['id'])
                : sprintf('p%02d', (int) $index + 1);
            $heading = is_string($entry['heading'] ?? null) ? trim($entry['heading']) : '';
            $html = is_string($entry['html'] ?? null) ? trim($entry['html']) : '';

            /** @var list<string> $anchors */
            $anchors = [];

            if (is_array($entry['anchors'] ?? null)) {
                foreach ($entry['anchors'] as $anchor) {
                    if (is_string($anchor) && trim($anchor) !== '' && trim($anchor) !== $id) {
                        $anchors[] = trim($anchor);
                    }
                }
            }

            if ($heading === '' && $html === '') {
                continue;
            }

            $sections[] = [
                'id' => $id,
                'heading' => $heading,
                'html' => $html,
                'anchors' => array_values(array_unique($anchors)),
            ];
        }

        return $sections;
    }

    /**
     * @return array{type: 'link'|'modal', form: string, title: string, button: string, url: string, article: string, topic: string, cta_id: string}
     */
    private function buildContextualCta(Post $post, Locale $locale): array
    {
        $localeCode = $locale->value;
        $targetForm = $post->target_form ?? PostTargetForm::F01;
        $articleCode = is_string($post->code) && trim($post->code) !== '' ? trim($post->code) : strtoupper($post->slug);
        $topic = is_string($post->source_topic) && trim($post->source_topic) !== ''
            ? trim($post->source_topic)
            : $post->slug;
        $ctaId = 'blog-'.strtolower($articleCode).'-cta';

        $title = $post->getTranslation('cta_title', $locale) ?? (string) __('pages.blog.cta_fallback_title');
        $button = $post->getTranslation('cta_button', $locale) ?? (string) __('pages.blog.cta_fallback_button');

        $queryBase = [
            'locale' => $localeCode,
            'source_article' => $articleCode,
            'source_topic' => $topic,
            'cta_id' => $ctaId,
        ];

        $url = match ($targetForm) {
            PostTargetForm::F01 => route('localized.documents', [...$queryBase, 'mode' => 'plan']).'#plan-form',
            PostTargetForm::F02 => route('localized.documents', [...$queryBase, 'mode' => 'check']).'#check-form',
            PostTargetForm::F03 => route('localized.documents', [...$queryBase, 'mode' => 'estimate']).'#estimate-form',
            PostTargetForm::F04 => route('localized.contacts', ['locale' => $localeCode]).'#contacts-form',
            PostTargetForm::F05 => route('localized.home', ['locale' => $localeCode]).'#steps-request',
            PostTargetForm::F06 => route('localized.home', ['locale' => $localeCode]).'#topic-consultation',
        };

        return [
            'type' => $targetForm === PostTargetForm::F04 ? 'modal' : 'link',
            'form' => $targetForm->value,
            'title' => $title,
            'button' => $button,
            'url' => $url,
            'article' => $articleCode,
            'topic' => $topic,
            'cta_id' => $ctaId,
        ];
    }
}

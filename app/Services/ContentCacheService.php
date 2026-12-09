<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\City;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Story;
use App\Models\TeamMember;
use App\Support\CacheKeys;
use App\Support\CacheModelHydrator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

final class ContentCacheService
{
    private const int TTL_SECONDS = 3600;

    /**
     * @return Collection<int, PostCategory>
     */
    public function postCategories(): Collection
    {
        $cached = Cache::get(CacheKeys::POST_CATEGORIES);

        if (is_array($cached)) {
            return CacheModelHydrator::hydrateCollection(PostCategory::class, $cached);
        }

        $categories = PostCategory::query()->ordered()->get();
        Cache::put(CacheKeys::POST_CATEGORIES, CacheModelHydrator::dehydrateCollection($categories), self::TTL_SECONDS);

        return $categories;
    }

    /**
     * @return Collection<int, Post>
     */
    public function publishedPosts(): Collection
    {
        $cached = Cache::get(CacheKeys::POSTS_PUBLISHED);

        if (is_array($cached)) {
            return CacheModelHydrator::hydrateCollection(Post::class, $cached, ['category' => PostCategory::class]);
        }

        $posts = Post::query()->with('category')->published()->ordered()->get();
        Cache::put(
            CacheKeys::POSTS_PUBLISHED,
            CacheModelHydrator::dehydrateCollection($posts, ['category']),
            self::TTL_SECONDS,
        );

        return $posts;
    }

    public function publishedPostBySlug(string $slug): ?Post
    {
        $normalized = strtolower(trim($slug));
        $cacheKey = CacheKeys::post($normalized);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            if (($cached['missing'] ?? false) === true) {
                return null;
            }

            if (is_array($cached['attributes'] ?? null)) {
                return CacheModelHydrator::hydrate(Post::class, $cached, ['category' => PostCategory::class]);
            }
        }

        $post = Post::query()->with('category')->published()->where('slug', $normalized)->first();

        Cache::put(
            $cacheKey,
            $post instanceof Post
                ? CacheModelHydrator::dehydrate($post, ['category'])
                : ['missing' => true],
            self::TTL_SECONDS,
        );

        return $post;
    }

    /**
     * @return Collection<int, Page>
     */
    public function publishedPages(): Collection
    {
        $cached = Cache::get(CacheKeys::PAGES_PUBLISHED);

        if (is_array($cached)) {
            return CacheModelHydrator::hydrateCollection(Page::class, $cached);
        }

        $pages = Page::query()->published()->orderBy('slug')->get();
        Cache::put(CacheKeys::PAGES_PUBLISHED, CacheModelHydrator::dehydrateCollection($pages), self::TTL_SECONDS);

        return $pages;
    }

    public function publishedPageBySlug(string $slug): ?Page
    {
        $normalized = strtolower(trim($slug));
        $cacheKey = CacheKeys::page($normalized);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            if (($cached['missing'] ?? false) === true) {
                return null;
            }

            if (is_array($cached['attributes'] ?? null)) {
                return CacheModelHydrator::hydrate(Page::class, $cached);
            }
        }

        $page = Page::query()->published()->where('slug', $normalized)->first();

        Cache::put(
            $cacheKey,
            $page instanceof Page
                ? CacheModelHydrator::dehydrate($page)
                : ['missing' => true],
            self::TTL_SECONDS,
        );

        return $page;
    }

    /**
     * @return Collection<int, Story>
     */
    public function publishedStories(): Collection
    {
        $cached = Cache::get(CacheKeys::STORIES_PUBLISHED);

        if (is_array($cached)) {
            return CacheModelHydrator::hydrateCollection(Story::class, $cached, ['city' => City::class]);
        }

        $stories = Story::query()->with('city')->published()->ordered()->get();
        Cache::put(
            CacheKeys::STORIES_PUBLISHED,
            CacheModelHydrator::dehydrateCollection($stories, ['city']),
            self::TTL_SECONDS,
        );

        return $stories;
    }

    /**
     * @return Collection<int, TeamMember>
     */
    public function publishedTeamMembers(): Collection
    {
        $cached = Cache::get(CacheKeys::TEAM_MEMBERS_PUBLISHED);

        if (is_array($cached)) {
            return CacheModelHydrator::hydrateCollection(TeamMember::class, $cached);
        }

        $members = TeamMember::query()->published()->ordered()->get();
        Cache::put(
            CacheKeys::TEAM_MEMBERS_PUBLISHED,
            CacheModelHydrator::dehydrateCollection($members),
            self::TTL_SECONDS,
        );

        return $members;
    }

    public function forgetPostCategories(): void
    {
        Cache::forget(CacheKeys::POST_CATEGORIES);
        Cache::forget(CacheKeys::POSTS_PUBLISHED);
    }

    /**
     * @param  list<string>  $slugs
     */
    public function forgetPosts(array $slugs = []): void
    {
        Cache::forget(CacheKeys::POSTS_PUBLISHED);
        Cache::forget(CacheKeys::SITEMAP_XML);

        foreach ($slugs as $slug) {
            if (trim($slug) !== '') {
                Cache::forget(CacheKeys::post($slug));
            }
        }
    }

    /**
     * @param  list<string>  $slugs
     */
    public function forgetPages(array $slugs = []): void
    {
        Cache::forget(CacheKeys::PAGES_PUBLISHED);
        Cache::forget(CacheKeys::SITEMAP_XML);

        $allSlugs = array_values(array_unique([...CacheKeys::KNOWN_PAGE_SLUGS, ...$slugs]));

        foreach ($allSlugs as $slug) {
            if (trim($slug) !== '') {
                Cache::forget(CacheKeys::page($slug));
            }
        }
    }

    public function forgetStories(): void
    {
        Cache::forget(CacheKeys::STORIES_PUBLISHED);
    }

    public function forgetTeamMembers(): void
    {
        Cache::forget(CacheKeys::TEAM_MEMBERS_PUBLISHED);
    }

    public function forgetAllContent(): void
    {
        $postSlugs = [];
        foreach (Post::query()->pluck('slug') as $slug) {
            if (is_string($slug)) {
                $postSlugs[] = $slug;
            }
        }

        $pageSlugs = [];
        foreach (Page::query()->pluck('slug') as $slug) {
            if (is_string($slug)) {
                $pageSlugs[] = $slug;
            }
        }

        $this->forgetPostCategories();
        $this->forgetPosts($postSlugs);
        $this->forgetPages($pageSlugs);
        $this->forgetStories();
        $this->forgetTeamMembers();
    }
}

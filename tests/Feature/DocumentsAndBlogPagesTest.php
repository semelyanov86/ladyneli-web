<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Enums\PostTargetForm;
use App\Models\Post;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;
use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    seed(SiteContentSeeder::class);
});

test('documents interactive hub renders on all 7 locales with F01-F03 modes, guide link, and zero legacy brand', function (Locale $locale): void {
    $response = get('/'.$locale->value.'/documents');

    $response
        ->assertOk()
        ->assertSeeHtml('lang="'.$locale->value.'"')
        ->assertSeeHtml('dir="'.$locale->direction().'"')
        ->assertSeeHtml('id="plan-form"')
        ->assertSeeHtml('id="check-form"')
        ->assertSeeHtml('id="estimate-form"')
        ->assertSeeHtml('data-form-id="F01"')
        ->assertSeeHtml('data-form-id="F02"')
        ->assertSeeHtml('data-form-id="F03"')
        ->assertSeeHtml('/'.$locale->value.'/guide');

    expect(strtolower($response->getContent() ?: ''))
        ->not->toContain('bineli');
})->with([
    'ru' => [Locale::Ru],
    'en' => [Locale::En],
    'de' => [Locale::De],
    'tr' => [Locale::Tr],
    'ka' => [Locale::Ka],
    'he' => [Locale::He],
    'ar' => [Locale::Ar],
]);

test('documents hub prefills F02 article context and F03 city, package, and addons from query parameters', function (): void {
    get('/ru/documents?mode=check&source_article=B02&source_topic=second-marriage-divorce-documents&cta_id=blog-b02-cta')
        ->assertOk()
        ->assertSeeHtml('data-f02-source-banner')
        ->assertSee('B02')
        ->assertSeeHtml('name="source_article" value="B02"')
        ->assertSeeHtml('name="source_topic"')
        ->assertSeeHtml('value="second-marriage-divorce-documents"');

    get('/ru/documents?mode=estimate&city=tbilisi&package=tbilisi-classic-for-two&addons=urgent-apostille,second-certificate-with-apostille')
        ->assertOk()
        ->assertSee('tbilisi-classic-for-two')
        ->assertSee('urgent-apostille')
        ->assertSee('second-certificate-with-apostille');
});

test('blog index renders categories, reading time, and pagination across all 7 locales', function (Locale $locale): void {
    $page1 = get('/'.$locale->value.'/blog');

    $page1
        ->assertOk()
        ->assertSeeHtml('lang="'.$locale->value.'"')
        ->assertSeeHtml('dir="'.$locale->direction().'"')
        ->assertSeeHtml('data-blog-category="all"')
        ->assertSeeHtml('data-blog-category="documents"')
        ->assertSeeHtml('?page=2');

    expect(strtolower($page1->getContent() ?: ''))
        ->not->toContain('bineli');

    get('/'.$locale->value.'/blog?page=2')->assertOk();
    get('/'.$locale->value.'/blog?category=documents')
        ->assertOk()
        ->assertSeeHtml('data-blog-card="B01"')
        ->assertSeeHtml('data-blog-card="B02"')
        ->assertDontSeeHtml('data-blog-card="B16"');
})->with([
    'ru' => [Locale::Ru],
    'en' => [Locale::En],
    'de' => [Locale::De],
    'tr' => [Locale::Tr],
    'ka' => [Locale::Ka],
    'he' => [Locale::He],
    'ar' => [Locale::Ar],
]);

test('all 16 blog articles B01-B16 render 200 across all 7 locales with anchors, contextual CTA, and RTL support', function (Locale $locale): void {
    $posts = Post::query()->published()->ordered()->get();

    expect($posts)->toHaveCount(16);

    foreach ($posts as $post) {
        $response = get('/'.$locale->value.'/blog/'.$post->slug);

        $targetForm = $post->target_form ?? PostTargetForm::F01;
        $postCode = (string) ($post->code ?? '');

        $response
            ->assertOk()
            ->assertSeeHtml('lang="'.$locale->value.'"')
            ->assertSeeHtml('dir="'.$locale->direction().'"')
            ->assertSeeHtml('id="p01"')
            ->assertSeeHtml('id="p07"')
            ->assertSeeHtml('data-article-cta="'.$targetForm->value.'"')
            ->assertSeeHtml('data-article-cta-trigger');

        if ($targetForm !== PostTargetForm::F04) {
            $response->assertSeeHtml('source_article='.$postCode);
        } else {
            $response->assertSee($postCode);
        }

        expect(strtolower($response->getContent() ?: ''))
            ->not->toContain('bineli', "Legacy brand leak on /{$locale->value}/blog/{$post->slug}");
    }
})->with([
    'ru' => [Locale::Ru],
    'en' => [Locale::En],
    'de' => [Locale::De],
    'tr' => [Locale::Tr],
    'ka' => [Locale::Ka],
    'he' => [Locale::He],
    'ar' => [Locale::Ar],
]);

test('unknown or unpublished blog articles return 404', function (): void {
    get('/ru/blog/non-existent-article')->assertNotFound();

    $draft = Post::factory()->create([
        'slug' => 'draft-internal-article',
        'is_published' => false,
    ]);

    get('/en/blog/'.$draft->slug)->assertNotFound();
});

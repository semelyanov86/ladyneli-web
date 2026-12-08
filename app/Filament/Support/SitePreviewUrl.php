<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Enums\Locale;
use App\Models\City;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\Story;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

final class SitePreviewUrl
{
    public static function forPost(Post $post, ?Locale $locale = null): string
    {
        $code = ($locale ?? Locale::default())->value;

        if (Route::has('localized.blog.show')) {
            return route('localized.blog.show', ['locale' => $code, 'slug' => $post->slug]);
        }

        return URL::to("/{$code}/blog/{$post->slug}");
    }

    public static function forPage(Page $page, ?Locale $locale = null): string
    {
        $code = ($locale ?? Locale::default())->value;

        if (Route::has('localized.page.show')) {
            return route('localized.page.show', ['locale' => $code, 'slug' => $page->slug]);
        }

        return URL::to("/{$code}/{$page->slug}");
    }

    public static function forCity(City $city, ?Locale $locale = null): string
    {
        $code = ($locale ?? Locale::default())->value;

        if (Route::has('localized.city.show')) {
            return route('localized.city.show', ['locale' => $code, 'slug' => $city->slug]);
        }

        return URL::to("/{$code}/cities/{$city->slug}");
    }

    public static function forPackage(Package $package, ?Locale $locale = null): string
    {
        $code = ($locale ?? Locale::default())->value;

        if (Route::has('localized.packages')) {
            return route('localized.packages', ['locale' => $code]).'#'.$package->slug;
        }

        return URL::to("/{$code}/packages").'#'.$package->slug;
    }

    public static function forStory(Story $story, ?Locale $locale = null): string
    {
        $code = ($locale ?? Locale::default())->value;

        if (Route::has('localized.stories')) {
            return route('localized.stories', ['locale' => $code]).'#'.$story->slug;
        }

        return URL::to("/{$code}/stories").'#'.$story->slug;
    }
}

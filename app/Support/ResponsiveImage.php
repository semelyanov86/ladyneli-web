<?php

declare(strict_types=1);

namespace App\Support;

final class ResponsiveImage
{
    /**
     * @var array<string, array{src: string, srcset: string, width: int, height: int}>
     */
    private const array VARIANTS = [
        '/images/content/b13-civil-registration.webp' => [
            'src' => '/images/content/b13-civil-registration-1080w.webp',
            'srcset' => '/images/content/b13-civil-registration-480w.webp 480w, /images/content/b13-civil-registration-720w.webp 720w, /images/content/b13-civil-registration-1080w.webp 1080w',
            'width' => 1080,
            'height' => 720,
        ],
        '/images/content/b13-wedding-ceremony.webp' => [
            'src' => '/images/content/b13-wedding-ceremony.webp',
            'srcset' => '/images/content/b13-wedding-ceremony-mobile.webp 780w, /images/content/b13-wedding-ceremony.webp 1536w',
            'width' => 1536,
            'height' => 1024,
        ],
        '/images/content/b14-georgian-wedding.webp' => [
            'src' => '/images/content/b14-georgian-wedding-960w.webp',
            'srcset' => '/images/content/b14-georgian-wedding-540w.webp 540w, /images/content/b14-georgian-wedding-960w.webp 960w, /images/content/b14-georgian-wedding-1280w.webp 1280w',
            'width' => 960,
            'height' => 720,
        ],
        '/images/content/b14-georgian-bridal-portrait.webp' => [
            'src' => '/images/content/b14-georgian-bridal-portrait.webp',
            'srcset' => '',
            'width' => 800,
            'height' => 533,
        ],
        '/images/content/b14-tbilisi-wedding-couple.webp' => [
            'src' => '/images/content/b14-tbilisi-wedding-couple.webp',
            'srcset' => '',
            'width' => 544,
            'height' => 782,
        ],
        '/images/content/blog-category-atlas.webp' => [
            'src' => '/images/content/blog-category-atlas-800w.webp',
            'srcset' => '/images/content/blog-category-atlas-480w.webp 480w, /images/content/blog-category-atlas-800w.webp 800w, /images/content/blog-category-atlas-1200w.webp 1200w',
            'width' => 800,
            'height' => 600,
        ],
        '/images/content/catalog-tbilisi.webp' => [
            'src' => '/images/content/catalog-tbilisi-1080w.webp',
            'srcset' => '/images/content/catalog-tbilisi-480w.webp 480w, /images/content/catalog-tbilisi-720w.webp 720w, /images/content/catalog-tbilisi-1080w.webp 1080w',
            'width' => 1080,
            'height' => 720,
        ],
        '/images/content/catalog-batumi.webp' => [
            'src' => '/images/content/catalog-batumi-1080w.webp',
            'srcset' => '/images/content/catalog-batumi-480w.webp 480w, /images/content/catalog-batumi-720w.webp 720w, /images/content/catalog-batumi-1080w.webp 1080w',
            'width' => 1080,
            'height' => 810,
        ],
        '/images/content/catalog-kutaisi.webp' => [
            'src' => '/images/content/catalog-kutaisi-1080w.webp',
            'srcset' => '/images/content/catalog-kutaisi-480w.webp 480w, /images/content/catalog-kutaisi-800w.webp 800w, /images/content/catalog-kutaisi-1080w.webp 1080w',
            'width' => 1080,
            'height' => 720,
        ],
    ];

    /**
     * @return array{src: string, srcset: string, width: int, height: int}
     */
    public static function forPath(string $path, int $defaultWidth = 960, int $defaultHeight = 640): array
    {
        $normalized = '/'.ltrim(trim($path), '/');

        return self::VARIANTS[$normalized] ?? [
            'src' => $path,
            'srcset' => '',
            'width' => $defaultWidth,
            'height' => $defaultHeight,
        ];
    }
}

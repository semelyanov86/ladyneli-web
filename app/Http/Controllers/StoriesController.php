<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ContentCacheService;
use Illuminate\Contracts\View\View;

final class StoriesController extends Controller
{
    public function __construct(
        private readonly ContentCacheService $contentCache,
    ) {}

    public function __invoke(string $locale): View
    {
        return view('pages.stories', [
            'stories' => $this->contentCache->publishedStories(),
        ]);
    }
}

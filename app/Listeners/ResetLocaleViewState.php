<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\Locale;
use Laravel\Octane\Events\RequestReceived;

final class ResetLocaleViewState
{
    public function handle(RequestReceived $event): void
    {
        $view = $event->sandbox->make('view');
        $defaultLocale = Locale::default();

        $view->share('currentLocale', $defaultLocale);
        $view->share('isRtl', $defaultLocale->isRtl());
    }
}

<?php

declare(strict_types=1);

namespace App\Providers;

use App\View\Composers\LayoutComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        View::composer(['layouts.app', 'components.site.*', 'pages.*'], LayoutComposer::class);

        RateLimiter::for('lead-submissions', static function (Request $request): array {
            $ip = (string) ($request->ip() ?? 'unknown');
            $limits = [
                Limit::perMinute(10)->by('lead-ip-min:'.$ip),
                Limit::perHour(60)->by('lead-ip-hour:'.$ip),
            ];

            if ($request->hasSession()) {
                $sessionId = $request->session()->getId();

                if ($sessionId !== '') {
                    $limits[] = Limit::perMinute(10)->by('lead-session-min:'.$sessionId);
                }
            }

            return $limits;
        });
    }
}

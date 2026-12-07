<?php

namespace App\Providers;

use App\Http\Middleware\TrackPageView;
use App\Models\CartoonRefusal;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Cartoon uploads are paid AI calls: a few per guest browser, and caps per
        // network that a whole venue behind one Wi-Fi address still fits under.
        // Each throttled upload is noted (once a minute per network) for the admin.
        RateLimiter::for('cartoon-uploads', function (Request $request) {
            $refuse = function (Request $request, array $headers) {
                CartoonRefusal::recordThrottled($request);

                return response()->json([
                    'success' => false,
                    'reason' => 'throttled',
                    'message_en' => 'Too many tries. Please wait a minute.',
                    'message_de' => 'Zu viele Versuche. Bitte warte eine Minute.',
                ], 429, $headers);
            };

            return [
                Limit::perMinute(4)->by('visitor:'.($request->cookie(TrackPageView::COOKIE) ?: $request->ip()))->response($refuse),
                Limit::perMinute(30)->by('ip:'.$request->ip())->response($refuse),
                Limit::perHour(100)->by('ip-hour:'.$request->ip())->response($refuse),
            ];
        });

        // The guest page polls a waiting cartoon every few seconds; this only
        // stops scripts hammering the status and download links.
        RateLimiter::for('cartoon-reads', function (Request $request) {
            return Limit::perMinute(90)->by('visitor:'.($request->cookie(TrackPageView::COOKIE) ?: $request->ip()));
        });
    }
}

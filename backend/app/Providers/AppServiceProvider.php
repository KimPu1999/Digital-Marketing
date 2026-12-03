<?php

namespace App\Providers;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Package;
use App\Models\PerformanceSlowQueryFingerprint;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Policies\BlogPostPolicy;
use App\Policies\FaqPolicy;
use App\Policies\PackagePolicy;
use App\Policies\PortfolioProjectPolicy;
use App\Policies\ServicePolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            return rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/').'/reset-password?token='.urlencode($token).'&email='.urlencode($notifiable->getEmailForPasswordReset());
        });
        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())]);
        });
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(Package::class, PackagePolicy::class);
        Gate::policy(PortfolioProject::class, PortfolioProjectPolicy::class);
        Gate::policy(BlogPost::class, BlogPostPolicy::class);
        Gate::policy(Faq::class, FaqPolicy::class);
        RateLimiter::for('admin-login', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });
        RateLimiter::for('public-leads', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });
        RateLimiter::for('registration-actions', function (Request $request) {
            return Limit::perMinute(30)->by(($request->user()?->getAuthIdentifier() ?? 'guest').'|'.$request->ip());
        });
        RateLimiter::for('public-quotes', function (Request $request) {
            return Limit::perMinute(3)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });
        RateLimiter::for('performance-web-vitals', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });
        if (! app()->runningInConsole() && config('performance.slow_query_logging')) {
            DB::listen(function (QueryExecuted $query): void {
                static $recording = false;
                if ($recording || $query->time < (float) config('performance.slow_query_threshold_ms')) {
                    return;
                }
                $recording = true;
                try {
                    $structure = preg_replace('/\s+/', ' ', trim($query->sql)) ?: $query->sql;
                    $fingerprint = hash('sha256', $structure);
                    $record = PerformanceSlowQueryFingerprint::firstOrNew(['query_fingerprint' => $fingerprint]);
                    $count = ((int) $record->execution_count) + 1;
                    $total = ((float) $record->total_duration_ms) + $query->time;
                    $record->fill([
                        'sql_structure' => $structure,
                        'module' => request()->route()?->uri(),
                        'execution_count' => $count,
                        'total_duration_ms' => $total,
                        'average_duration_ms' => $total / $count,
                        'max_duration_ms' => max((float) $record->max_duration_ms, $query->time),
                        'last_duration_ms' => $query->time,
                        'last_observed_at' => now(),
                    ])->save();
                } finally {
                    $recording = false;
                }
            });
        }
    }
}

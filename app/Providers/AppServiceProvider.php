<?php

namespace App\Providers;

use App\Models\Workspace;
use App\Services\ActivityLogger;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\CustomerVerificationService;
use App\Services\CustomerViewService;
use App\Services\InvoiceService;
use App\Services\InvoiceStatusService;
use App\Services\JobService;
use App\Services\OutboxService;
use App\Services\PaymentService;
use App\Services\PublicRequestService;
use App\Services\QuotationService;
use App\Services\SecureAccessService;
use App\Services\SequenceService;
use App\Services\SubscriptionService;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(WorkspaceContext::class);
        $this->app->scoped(WorkspacePermission::class);
        $this->app->scoped(ActivityLogger::class);
        $this->app->scoped(OutboxService::class);
        $this->app->scoped(SequenceService::class);
        $this->app->scoped(SecureAccessService::class);
        $this->app->scoped(AvailabilityService::class);
        $this->app->scoped(SubscriptionService::class);
        $this->app->scoped(InvoiceStatusService::class);
        $this->app->scoped(CustomerViewService::class);
        $this->app->scoped(CustomerVerificationService::class);
        $this->app->scoped(PublicRequestService::class);
        $this->app->scoped(QuotationService::class);
        $this->app->scoped(BookingService::class);
        $this->app->scoped(JobService::class);
        $this->app->scoped(InvoiceService::class);
        $this->app->scoped(PaymentService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        RateLimiter::for('public-booking', function (Request $request) {
            $workspace = $request->route('workspace');

            return Limit::perMinute(10)
                ->by($request->ip().'|'.($workspace instanceof Workspace ? $workspace->getKey() : (is_string($workspace) ? $workspace : 'unknown')));
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

<?php

namespace App\Providers;

use App\Contracts\PrintletClient;
use App\Contracts\WhatsAppClient;
use App\Models\ArtistPricingProfile;
use App\Models\Listing;
use App\Models\PricingSetting;
use App\Observers\ArtistPricingProfileObserver;
use App\Observers\ListingPricingObserver;
use App\Observers\PricingSettingObserver;
use App\Payments\CashOnDeliveryPayment;
use App\Payments\InstapayPayment;
use App\Services\Cart\CartManager;
use App\Services\PaymentService;
use App\Services\Printlet\Events\WebhookVerifier;
use App\Services\Printlet\HttpPrintletClient;
use App\Services\Printlet\PrintletConfig;
use App\Services\Printlet\UnavailablePrintletClient;
use App\Services\WhatsApp\MetaWhatsAppClient;
use App\Services\WhatsApp\UnavailableWhatsAppClient;
use App\Services\WhatsApp\WhatsAppConfig;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CartManager::class);

        $this->app->singleton(PrintletConfig::class, fn () => PrintletConfig::fromConfig());
        $this->app->bind(WebhookVerifier::class, fn () => WebhookVerifier::fromConfig());

        $this->app->bind(PrintletClient::class, fn ($app) => $app->make(PrintletConfig::class)->isConfigured()
            ? new HttpPrintletClient($app->make(PrintletConfig::class))
            : new UnavailablePrintletClient);

        $this->app->singleton(WhatsAppConfig::class, fn () => WhatsAppConfig::fromConfig());

        $this->app->bind(WhatsAppClient::class, fn ($app) => $app->make(WhatsAppConfig::class)->isConfigured()
            ? new MetaWhatsAppClient($app->make(WhatsAppConfig::class))
            : new UnavailableWhatsAppClient);

        $this->app->singleton(PaymentService::class, function () {
            $service = new PaymentService;

            // Register payment drivers here.
            // To add Stripe, PayPal, etc. — just call $service->register(new StripePayment());
            $service->register(new CashOnDeliveryPayment);
            $service->register(new InstapayPayment);

            return $service;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        Gate::before(function ($user, string $ability) {
            return $user->hasRole('admin') ? true : null;
        });

        Listing::observe(ListingPricingObserver::class);
        ArtistPricingProfile::observe(ArtistPricingProfileObserver::class);
        PricingSetting::observe(PricingSettingObserver::class);

        $this->configureDefaults();

        DevCommands::artisan('serve --host=0.0.0.0', 'server');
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

    /**
     * Named limiters, so every rule has its own counter (plain `throttle:N,M` routes share one per IP).
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        // Generous on purpose: many mobile customers share one IP address.
        RateLimiter::for('cart', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
    }
}

<?php

namespace App\Providers;

use App\Contracts\PrintletClient;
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
use Carbon\CarbonImmutable;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
}

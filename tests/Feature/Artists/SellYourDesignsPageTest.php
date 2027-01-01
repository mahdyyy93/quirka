<?php

namespace Tests\Feature\Artists;

use App\Livewire\SellYourDesigns;
use App\Models\CatalogProduct;
use App\Models\CatalogVariant;
use App\Models\PricingSetting;
use App\Models\User;
use App\Services\Pricing\PricingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SellYourDesignsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function costedProduct(string $name, array $costs, bool $enabled = true): CatalogProduct
    {
        $product = CatalogProduct::factory()->create(['name' => $name, 'is_enabled' => $enabled]);

        foreach ($costs as $cost) {
            CatalogVariant::factory()->create(['catalog_product_id' => $product->id, 'print_cost' => $cost]);
        }

        return $product;
    }

    public function test_the_old_sell_your_art_address_redirects_to_the_page(): void
    {
        $this->get('/sell-your-art')->assertStatus(301)->assertRedirect(route('artists.join'));
    }

    public function test_a_guest_can_open_the_page_and_the_apply_link_targets_the_application_form(): void
    {
        $this->costedProduct('Framed Poster', [80.00]);

        $this->get(route('artists.join'))
            ->assertOk()
            ->assertSee('We sell your designs', false)
            ->assertSee('href="'.route('artist-applications.create').'"', false)
            ->assertSee('Apply to sell');
    }

    public function test_an_artist_is_sent_to_their_designs_instead_of_the_application(): void
    {
        $this->actingAs(User::factory()->artist()->create())
            ->get(route('artists.join'))
            ->assertOk()
            ->assertSee('Go to your designs')
            ->assertSee('href="'.route('designs.index').'"', false)
            ->assertDontSee('Apply to sell');
    }

    public function test_only_enabled_products_with_a_print_cost_are_offered(): void
    {
        $this->costedProduct('Framed Poster', [120.00, 80.00]);
        $this->costedProduct('Hidden Mug', [60.00], enabled: false);
        $this->costedProduct('Uncosted Tote', [null]);

        $this->get(route('artists.join'))
            ->assertOk()
            ->assertSee('Framed Poster (print from EGP 80.00)')
            ->assertDontSee('Hidden Mug')
            ->assertDontSee('Uncosted Tote');
    }

    public function test_calculator_matches_the_pricing_calculator(): void
    {
        $this->costedProduct('Framed Poster', [200.00]);
        $tee = $this->costedProduct('T-Shirt', [150.00, 175.00]);
        $settings = PricingSetting::current();

        $expected = app(PricingCalculator::class)->calculate(
            [150.00],
            60.00,
            60.00,
            (float) $settings->platform_percent,
            (float) $settings->platform_fixed_fee_per_item,
            (float) $settings->rounding_step,
        )[0];

        Livewire::test(SellYourDesigns::class)
            ->set('productId', $tee->id)
            ->set('profit', 60)
            ->set('salesPerMonth', 12)
            ->assertSet('breakdown.unitPrice', $expected->unitPrice)
            ->assertSet('breakdown.artistProfit', 60.0)
            ->assertSee('EGP '.number_format($expected->unitPrice, 2))
            ->assertSee('EGP '.number_format(60 * 12, 2));
    }

    public function test_profit_and_sales_are_clamped_to_their_limits(): void
    {
        $this->costedProduct('Framed Poster', [100.00]);
        $settings = PricingSetting::current();

        Livewire::test(SellYourDesigns::class)
            ->set('profit', 1)
            ->assertSet('profit', (float) $settings->artist_profit_floor)
            ->set('profit', 100000)
            ->assertSet('profit', (float) $settings->artist_profit_ceiling)
            ->set('salesPerMonth', 0)
            ->assertSet('salesPerMonth', SellYourDesigns::MIN_SALES_PER_MONTH)
            ->set('salesPerMonth', 9999)
            ->assertSet('salesPerMonth', SellYourDesigns::MAX_SALES_PER_MONTH);
    }

    public function test_page_shows_coming_soon_without_costed_products(): void
    {
        $this->costedProduct('Uncosted Tote', [null]);

        $this->get(route('artists.join'))
            ->assertOk()
            ->assertSee('Product prices coming soon')
            ->assertDontSee('Estimated monthly earnings');
    }

    public function test_referral_perk_uses_the_highest_configured_tier(): void
    {
        $this->costedProduct('Framed Poster', [100.00]);
        config(['shop.referrals.tiers' => [
            ['delivered_orders' => 10, 'waive' => 0.25],
            ['delivered_orders' => 25, 'waive' => 0.75],
        ]]);

        $this->get(route('artists.join'))
            ->assertSee("keep up to 75% of Quirka's cut when you bring buyers with your link", false);
    }
}

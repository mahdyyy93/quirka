<?php

namespace Tests\Feature;

use App\Models\CatalogProduct;
use App\Models\CatalogVariant;
use App\Models\ListingVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class CartTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    public function test_two_variants_of_the_same_listing_stay_as_separate_cart_lines(): void
    {
        [, [$a4, $a3]] = $this->makeLiveListing([['A4', 100, 155], ['A3', 200, 300]]);

        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a4->id])->assertOk();
        $response = $this->postJson(route('cart.add'), ['quantity' => 2, 'listing_variant_id' => $a3->id]);

        $response->assertOk()->assertJsonPath('cartCount', 3)->assertJsonPath('item.variant_label', 'A3')->assertJsonPath('item.unit_price', 300);

        $cart = $this->get(route('cart.index'))->assertOk()->viewData('items');
        $this->assertCount(2, $cart);
        $this->assertEquals(155 + 600, $cart->sum('line_total'));
    }

    public function test_adding_same_variant_again_increases_quantity(): void
    {
        [, [$a4]] = $this->makeLiveListing();

        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a4->id]);
        $this->postJson(route('cart.add'), ['quantity' => 2, 'listing_variant_id' => $a4->id]);

        $items = $this->get(route('cart.index'))->viewData('items');
        $this->assertCount(1, $items);
        $this->assertEquals(3, $items->first()['quantity']);
    }

    public function test_updating_quantity_keeps_the_selected_variant(): void
    {
        [, [$a4, $a3]] = $this->makeLiveListing([['A4', 100, 155], ['A3', 200, 300]]);

        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a4->id]);
        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a3->id]);

        $this->patch(route('cart.update', 'lv'.$a3->id), ['quantity' => 5])->assertRedirect();

        $byVariant = $this->get(route('cart.index'))->viewData('items')->keyBy(fn ($i) => $i['variant']->id);
        $this->assertEquals(1, $byVariant[$a4->id]['quantity']);
        $this->assertEquals(5, $byVariant[$a3->id]['quantity']);
        $this->assertEquals(300.0, $byVariant[$a3->id]['unit_price']);
    }

    public function test_removing_one_variant_leaves_the_other(): void
    {
        [, [$a4, $a3]] = $this->makeLiveListing([['A4', 100, 155], ['A3', 200, 300]]);

        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a4->id]);
        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $a3->id]);

        $this->delete(route('cart.remove', 'lv'.$a4->id))->assertRedirect();

        $items = $this->get(route('cart.index'))->viewData('items');
        $this->assertCount(1, $items);
        $this->assertSame($a3->id, $items->first()['variant']->id);
    }

    public function test_unpurchasable_variants_are_rejected(): void
    {
        [$listing, [$variant]] = $this->makeLiveListing();
        $unpriced = ListingVariant::factory()->unpriced()->create(['listing_id' => $listing->id]);
        [, [$disabled]] = $this->makeLiveListing(product: CatalogProduct::factory()->disabled()->create());
        $retired = ListingVariant::factory()->create([
            'listing_id' => $listing->id,
            'catalog_variant_id' => CatalogVariant::factory()->inactive()->create(['catalog_product_id' => $listing->catalog_product_id]),
        ]);

        foreach ([$unpriced, $disabled, $retired] as $rejected) {
            $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $rejected->id])
                ->assertStatus(422)
                ->assertJsonPath('success', false);
        }

        $this->assertCount(0, $this->get(route('cart.index'))->viewData('items'));
    }

    public function test_products_requiring_a_phone_model_validate_it(): void
    {
        [, [$case]] = $this->makeLiveListing(product: CatalogProduct::factory()->requiringPhoneModel()->create());

        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $case->id])->assertStatus(422);
        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $case->id, 'phone_model' => 'Nokia 3310'])->assertStatus(422);

        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $case->id, 'phone_model' => 'iPhone 15'])
            ->assertOk()
            ->assertJsonPath('item.phone_model', 'iPhone 15');

        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $case->id, 'phone_model' => 'Galaxy S24'])->assertOk();
        $this->assertCount(2, $this->get(route('cart.index'))->viewData('items'));
    }

    public function test_lines_whose_design_is_unapproved_disappear_from_the_cart(): void
    {
        [$listing, [$variant]] = $this->makeLiveListing();

        $this->postJson(route('cart.add'), ['quantity' => 1, 'listing_variant_id' => $variant->id])->assertOk();
        $listing->design->update(['status' => 'rejected']);

        $this->assertCount(0, $this->get(route('cart.index'))->viewData('items'));
    }
}

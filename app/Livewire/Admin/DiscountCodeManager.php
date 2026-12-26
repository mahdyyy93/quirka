<?php

namespace App\Livewire\Admin;

use App\Models\DiscountCode;
use App\Services\Discounts\DiscountCodes;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Every discount code with its sales. Managers may look; admins create platform codes (paid for out of
 * Quirka's cut) and can turn any code, an artist's included, on or off.
 */
#[Layout('layouts.back-office')]
class DiscountCodeManager extends Component
{
    public string $search = '';

    /** Which codes the list shows: all, platform (Quirka pays) or artist (the artist pays). */
    #[Url(except: 'all')]
    public string $owner = 'all';

    public string $code = '';

    public string $type = DiscountCode::TYPE_PERCENT;

    public ?float $value = 10;

    public ?float $max_discount = null;

    public ?float $min_order_amount = null;

    public ?string $starts_at = null;

    public ?string $ends_at = null;

    public ?int $max_redemptions = null;

    public int $max_per_customer = 1;

    public function mount(): void
    {
        $this->authorize('discount-codes.view');
    }

    public function create(): void
    {
        $this->authorize('discount-codes.manage');

        $this->code = DiscountCode::normalize($this->code);

        $this->validate([
            'code' => ['required', 'regex:'.DiscountCode::FORMAT, Rule::unique('discount_codes', 'code')],
            'type' => ['required', Rule::in([DiscountCode::TYPE_PERCENT, DiscountCode::TYPE_FIXED])],
            'value' => $this->type === DiscountCode::TYPE_PERCENT
                ? ['required', 'numeric', 'min:1', 'max:100']
                : ['required', 'numeric', 'min:1', 'max:100000'],
            'max_discount' => ['nullable', 'numeric', 'min:1'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at', 'after_or_equal:today'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
            'max_per_customer' => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'code.regex' => 'Use 3 to 32 letters, numbers or dashes.',
        ]);

        DiscountCode::create([
            'code' => $this->code,
            'artist_id' => null,
            'type' => $this->type,
            'value' => $this->value,
            'max_discount' => $this->max_discount,
            'min_order_amount' => $this->min_order_amount,
            'starts_at' => $this->starts_at ? now()->parse($this->starts_at)->startOfDay() : null,
            'ends_at' => $this->ends_at ? now()->parse($this->ends_at)->endOfDay() : null,
            'max_redemptions' => $this->max_redemptions,
            'max_per_customer' => $this->max_per_customer,
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        session()->flash('message', "Platform code {$this->code} created.");
        $this->reset('code', 'max_discount', 'min_order_amount', 'starts_at', 'ends_at', 'max_redemptions');
    }

    public function toggle(int $codeId): void
    {
        $this->authorize('discount-codes.manage');

        $code = DiscountCode::findOrFail($codeId);
        $code->update(['is_active' => ! $code->is_active]);
    }

    public function render(): View
    {
        $this->authorize('discount-codes.view');

        $codes = DiscountCode::with('artist:id,name')
            ->when($this->search !== '', fn ($query) => $query->where('code', 'like', '%'.DiscountCode::normalize($this->search).'%'))
            ->when($this->owner === 'platform', fn ($query) => $query->whereNull('artist_id'))
            ->when($this->owner === 'artist', fn ($query) => $query->whereNotNull('artist_id'))
            ->latest()
            ->limit(200)
            ->get();

        return view('livewire.admin.discount-code-manager', [
            'codes' => $codes,
            'usage' => app(DiscountCodes::class)->usage($codes),
        ]);
    }
}

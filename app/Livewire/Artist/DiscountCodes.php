<?php

namespace App\Livewire\Artist;

use App\Models\DiscountCode;
use App\Services\Discounts\DiscountCodes as DiscountCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * An artist's own discount codes. They apply only to the artist's designs and come out of the artist's
 * profit, so artists can create them without approval, up to a few active codes each.
 */
#[Layout('layouts.back-office')]
class DiscountCodes extends Component
{
    public string $code = '';

    public string $type = DiscountCode::TYPE_PERCENT;

    public ?float $value = 10;

    public ?string $ends_at = null;

    public ?int $max_redemptions = null;

    public function create(): void
    {
        $this->authorize('artist.discount-codes');

        $this->code = DiscountCode::normalize($this->code);
        $maxPercent = (float) config('shop.discounts.artist_max_percent', 50);

        $this->validate([
            'code' => ['required', 'regex:'.DiscountCode::FORMAT, Rule::unique('discount_codes', 'code')],
            'type' => ['required', Rule::in([DiscountCode::TYPE_PERCENT, DiscountCode::TYPE_FIXED])],
            'value' => $this->type === DiscountCode::TYPE_PERCENT
                ? ['required', 'numeric', 'min:1', 'max:'.$maxPercent]
                : ['required', 'numeric', 'min:1', 'max:10000'],
            'ends_at' => ['nullable', 'date', 'after:today'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
        ], [
            'code.regex' => 'Use 3 to 32 letters, numbers or dashes.',
            'code.unique' => 'That code is taken. Try another.',
        ]);

        $this->ensureUnderActiveLimit();

        DiscountCode::create([
            'code' => $this->code,
            'artist_id' => Auth::id(),
            'type' => $this->type,
            'value' => $this->value,
            'ends_at' => $this->ends_at ? now()->parse($this->ends_at)->endOfDay() : null,
            'max_redemptions' => $this->max_redemptions,
            'max_per_customer' => 1,
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        session()->flash('message', "Code {$this->code} is live. Share your link so followers get it automatically.");
        $this->reset('code', 'ends_at', 'max_redemptions');
    }

    public function toggle(int $codeId): void
    {
        $this->authorize('artist.discount-codes');

        $code = DiscountCode::where('artist_id', Auth::id())->findOrFail($codeId);

        if (! $code->is_active) {
            $this->ensureUnderActiveLimit();
        }

        $code->update(['is_active' => ! $code->is_active]);
    }

    private function ensureUnderActiveLimit(): void
    {
        $limit = (int) config('shop.discounts.artist_max_active_codes', 5);

        if (DiscountCode::where('artist_id', Auth::id())->where('is_active', true)->count() >= $limit) {
            throw ValidationException::withMessages(['code' => "You can have up to {$limit} active codes. Turn one off first."]);
        }
    }

    public function render(): View
    {
        $service = app(DiscountCodeService::class);
        $this->authorize('artist.discount-codes');

        $codes = DiscountCode::where('artist_id', Auth::id())->latest()->get();

        return view('livewire.artist.discount-codes', [
            'codes' => $codes,
            'usage' => $service->usage($codes),
            'shopUrl' => route('shop.artist', Auth::id()),
            'maxPercent' => (float) config('shop.discounts.artist_max_percent', 50),
        ]);
    }
}

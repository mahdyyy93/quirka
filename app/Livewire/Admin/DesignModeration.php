<?php

namespace App\Livewire\Admin;

use App\Enums\DesignStatus;
use App\Models\Design;
use App\Models\Listing;
use App\Services\Designs\DesignService;
use App\Support\BackOfficeMenu;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.back-office')]
class DesignModeration extends Component
{
    #[Locked]
    public ?int $rejectingId = null;

    public string $reason = '';

    public function approve(int $designId, DesignService $designs): void
    {
        abort_unless(Auth::user()?->can('designs.moderate'), 403);

        $designs->approve(Design::findOrFail($designId), Auth::user());
        $this->refreshSidebarCount();
        session()->flash('message', 'Design approved.');
    }

    public function startReject(int $designId): void
    {
        abort_unless(Auth::user()?->can('designs.moderate'), 403);

        $this->rejectingId = $designId;
        $this->reason = '';
    }

    public function reject(DesignService $designs): void
    {
        abort_unless(Auth::user()?->can('designs.moderate'), 403);

        $this->validate(['reason' => ['required', 'string', 'max:1000']]);

        $designs->reject(Design::findOrFail($this->rejectingId), Auth::user(), $this->reason);

        $this->reset(['rejectingId', 'reason']);
        $this->refreshSidebarCount();
        session()->flash('message', 'Design rejected.');
    }

    private function refreshSidebarCount(): void
    {
        $this->dispatch('back-office-badge', key: 'designs.submitted', count: BackOfficeMenu::badgeCount('designs.submitted'));
    }

    public function render(): View
    {
        abort_unless(Auth::user()?->can('designs.moderate'), 403);

        return view('livewire.admin.design-moderation', [
            'designs' => Design::with(['user', 'listings.catalogProduct'])
                ->where('status', DesignStatus::SUBMITTED->value)
                ->oldest()
                ->get(),
            // Approved, yet hidden because a product it is listed on still needs approval.
            'awaitingProduct' => Design::approved()
                ->whereNull('deactivated_at')
                ->whereHas('listings.catalogProduct', fn ($query) => $query->where('is_enabled', false))
                ->whereNotIn('id', Listing::query()->live()->select('design_id'))
                ->oldest()
                ->get(),
            // Approved, yet hidden from the gallery because no variant has been costed.
            'awaitingCost' => Design::approved()
                ->whereNull('deactivated_at')
                ->whereHas('listings.variants', fn ($query) => $query->where('is_active', true)->whereNull('print_cost'))
                ->whereDoesntHave('listings.variants', fn ($query) => $query->whereNotNull('price'))
                ->oldest()
                ->get(),
        ]);
    }
}

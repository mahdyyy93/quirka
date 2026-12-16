<?php

namespace App\Livewire\Artist\Designs;

use App\Models\Design;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.back-office')]
class Index extends Component
{
    public function render(): View
    {
        $user = Auth::user();
        abort_unless($user?->can('designs.view'), 403);

        $designs = Design::query()
            ->with(['listings.catalogProduct'])
            ->when(! $user->can('designs.view-all'), fn ($query) => $query->where('user_id', $user->id))
            ->latest()
            ->get();

        return view('livewire.artist.designs.index', ['designs' => $designs]);
    }
}

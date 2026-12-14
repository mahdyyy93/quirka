<?php

namespace App\Livewire\Artist\Designs;

use App\Services\Designs\DesignService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.back-office')]
class Create extends Component
{
    use WithFileUploads;

    public string $title = '';

    public string $description = '';

    public bool $rights_attested = false;

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    public function save(DesignService $designs): void
    {
        $user = Auth::user();
        abort_unless($user?->can('designs.create'), 403);

        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'rights_attested' => ['accepted'],
            'file' => ['required', 'file', 'max:'.(DesignService::MAX_BYTES / 1024)],
        ], ['rights_attested.accepted' => 'You must confirm you own the rights to this artwork.']);

        $design = $designs->create($user, $this->file, [
            'title' => $this->title,
            'description' => $this->description ?: null,
        ]);

        session()->flash('message', 'Design uploaded. Add products to it, then submit it for review.');

        $this->redirectRoute('artist.designs.manage', $design);
    }

    public function render(): View
    {
        abort_unless(Auth::user()?->can('designs.create'), 403);

        return view('livewire.artist.designs.create');
    }
}

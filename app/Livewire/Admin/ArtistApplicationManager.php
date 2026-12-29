<?php

namespace App\Livewire\Admin;

use App\Enums\ArtistApplicationStatus;
use App\Models\ArtistApplication;
use App\Models\ArtistProgramSetting;
use App\Models\User;
use App\Services\ArtistApplicationService;
use App\Services\Artists\FoundingArtists;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.back-office')]
class ArtistApplicationManager extends Component
{
    use WithPagination;

    public string $statusFilter = 'all';

    public string $search = '';

    public ?int $selectedApplicationId = null;

    public string $reviewNotes = '';

    public string $rejectionReason = '';

    public string $flashMessage = '';

    public string $flashType = 'success';

    public ?int $foundingArtistLimit = null;

    public function mount(): void
    {
        $this->foundingArtistLimit = ArtistProgramSetting::current()->founding_artist_limit;
    }

    /**
     * How many of the first approved artists become Founding Artists. Existing badges are kept if it is lowered.
     */
    public function saveFoundingArtistLimit(): void
    {
        abort_unless(Auth::user()?->can('artist-applications.approve'), 403);

        $this->validate([
            'foundingArtistLimit' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);

        ArtistProgramSetting::current()->update(['founding_artist_limit' => $this->foundingArtistLimit]);

        $this->notify('Founding artist limit saved.');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function inspectApplication(int $applicationId): void
    {
        $application = ArtistApplication::findOrFail($applicationId);
        $this->authorize('view', $application);

        $this->selectedApplicationId = $application->id;
        $this->reviewNotes = $application->review_notes ?? '';
        $this->rejectionReason = $application->rejection_reason ?? '';
        $this->resetValidation();
    }

    public function closeInspection(): void
    {
        $this->selectedApplicationId = null;
        $this->reviewNotes = '';
        $this->rejectionReason = '';
        $this->resetValidation();
    }

    public function markUnderReview(int $applicationId, ArtistApplicationService $service): void
    {
        $application = ArtistApplication::findOrFail($applicationId);
        $this->authorize('markUnderReview', $application);

        /** @var User $reviewer */
        $reviewer = Auth::user();

        try {
            $service->markUnderReview($application, $reviewer, $this->reviewNotes);
            $this->notify("Application #{$application->id} moved to Under Review.");
        } catch (DomainException $e) {
            $this->notify($e->getMessage(), 'error');
        }
    }

    public function approve(int $applicationId, ArtistApplicationService $service): void
    {
        $application = ArtistApplication::findOrFail($applicationId);
        $this->authorize('approve', $application);

        /** @var User $reviewer */
        $reviewer = Auth::user();

        $this->validate([
            'reviewNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $service->approve($application, $reviewer, $this->reviewNotes);
            $this->notify("Application #{$application->id} approved. Artist access granted and wallet provisioning queued.");
        } catch (DomainException $e) {
            $this->notify($e->getMessage(), 'error');
        }
    }

    public function reject(int $applicationId, ArtistApplicationService $service): void
    {
        $application = ArtistApplication::findOrFail($applicationId);
        $this->authorize('reject', $application);

        /** @var User $reviewer */
        $reviewer = Auth::user();

        $this->validate([
            'rejectionReason' => ['required', 'string', 'min:10', 'max:2000'],
            'reviewNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $service->reject($application, $reviewer, $this->rejectionReason, $this->reviewNotes);
            $this->notify("Application #{$application->id} marked as Not Approved.");
        } catch (DomainException $e) {
            $this->notify($e->getMessage(), 'error');
        }
    }

    public function notify(string $message, string $type = 'success'): void
    {
        $this->flashMessage = $message;
        $this->flashType = $type;
    }

    public function render(): View
    {
        $this->authorize('viewAny', ArtistApplication::class);

        $applications = ArtistApplication::with(['user', 'reviewer'])
            ->when($this->statusFilter !== 'all', fn ($q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('artist_display_name', 'like', $term)
                        ->orWhereHas('user', function ($userQuery) use ($term) {
                            $userQuery->where('name', 'like', $term)
                                ->orWhere('email', 'like', $term);
                        });
                });
            })
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(15);

        $counts = [
            'all' => ArtistApplication::count(),
            'pending' => ArtistApplication::where('status', ArtistApplicationStatus::PENDING->value)->count(),
            'under_review' => ArtistApplication::where('status', ArtistApplicationStatus::UNDER_REVIEW->value)->count(),
            'approved' => ArtistApplication::where('status', ArtistApplicationStatus::APPROVED->value)->count(),
            'rejected' => ArtistApplication::where('status', ArtistApplicationStatus::REJECTED->value)->count(),
        ];

        $selectedApplication = $this->selectedApplicationId
            ? ArtistApplication::with(['user', 'reviewer', 'histories.actor'])->find($this->selectedApplicationId)
            : null;

        return view('livewire.admin.artist-application-manager', [
            'applications' => $applications,
            'counts' => $counts,
            'selectedApplication' => $selectedApplication,
            'foundingArtistCount' => app(FoundingArtists::class)->count(),
            'canManageFounding' => (bool) Auth::user()?->can('artist-applications.approve'),
        ]);
    }
}

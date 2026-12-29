<?php

namespace App\Livewire\Admin;

use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Messages from the "Contact us" page. Staff reply from their own email app or WhatsApp, then mark the
 * message handled.
 */
#[Layout('layouts.back-office')]
class ContactMessageManager extends Component
{
    use WithPagination;

    public string $search = '';

    /** Which messages the list shows: open, handled or all. */
    #[Url(except: 'open')]
    public string $status = 'open';

    public function mount(): void
    {
        $this->authorize('contact-messages.view');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function markHandled(int $messageId): void
    {
        $this->authorize('contact-messages.manage');

        // Only an open message, so whoever handled it first stays on record.
        ContactMessage::open()->whereKey($messageId)->update(['handled_at' => now(), 'handled_by' => Auth::id()]);
    }

    public function reopen(int $messageId): void
    {
        $this->authorize('contact-messages.manage');

        ContactMessage::findOrFail($messageId)->update(['handled_at' => null, 'handled_by' => null]);
    }

    public function render(): View
    {
        $this->authorize('contact-messages.view');

        return view('livewire.admin.contact-message-manager', [
            'messages' => ContactMessage::with('handler:id,name')
                ->when($this->status === 'open', fn (Builder $query) => $query->whereNull('handled_at'))
                ->when($this->status === 'handled', fn (Builder $query) => $query->whereNotNull('handled_at'))
                ->when(trim($this->search) !== '', fn (Builder $query) => $this->applySearch($query))
                ->latest()
                ->latest('id')
                ->paginate(20),
        ]);
    }

    /**
     * Match name, email or phone. Phones are stored as +20…, so a local 010… search drops its leading zero.
     *
     * @param  Builder<ContactMessage>  $query
     */
    private function applySearch(Builder $query): void
    {
        $term = trim($this->search);
        $digits = ltrim(preg_replace('/[\s\-()+]/', '', $term) ?? '', '0');

        $query->where(function (Builder $query) use ($term, $digits): void {
            $query->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%");

            if (ctype_digit($digits)) {
                $query->orWhere('phone', 'like', "%{$digits}%");
            }
        });
    }
}

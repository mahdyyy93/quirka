<?php

namespace App\Livewire\Admin;

use App\Models\FulfillmentSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.back-office')]
class FulfillmentSettings extends Component
{
    public bool $autoCommitPrepaid = false;

    public bool $autoCommitCod = false;

    public function mount(): void
    {
        abort_unless(Auth::user()?->can('fulfillment.manage'), 403);

        $settings = FulfillmentSetting::current();
        $this->autoCommitPrepaid = $settings->auto_commit_prepaid;
        $this->autoCommitCod = $settings->auto_commit_cod;
    }

    public function save(): void
    {
        abort_unless(Auth::user()?->can('fulfillment.manage'), 403);

        FulfillmentSetting::current()->update([
            'auto_commit_prepaid' => $this->autoCommitPrepaid,
            'auto_commit_cod' => $this->autoCommitCod,
        ]);

        session()->flash('message', 'Fulfillment payment settings saved.');
    }

    public function render(): View
    {
        abort_unless(Auth::user()?->can('fulfillment.manage'), 403);

        return view('livewire.admin.fulfillment-settings');
    }
}

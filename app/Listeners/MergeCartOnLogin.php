<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Cart\CartManager;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Log;

class MergeCartOnLogin
{
    public function __construct(
        protected CartManager $cartManager
    ) {}

    /**
     * Move guest session cart items into the user's persistent cart on login.
     */
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        try {
            $mergedExisting = $this->cartManager->mergeSessionIntoDatabase($event->user);

            if ($mergedExisting) {
                session()->flash('cart_merged', 'We found an existing saved cart on your account and merged your items.');
            }
        } catch (\Throwable $e) {
            Log::error('Failed to merge session cart on login', [
                'user_id' => $event->user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

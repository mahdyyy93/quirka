<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Services\Auth\CodeThrottledException;
use App\Services\Auth\EmailLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Create a customer account, then sign in with the emailed code (which also verifies the address).
     */
    public function store(Request $request, EmailLogin $emailLogin): RedirectResponse
    {
        $request->merge(['email' => EmailLogin::normalizeEmail((string) $request->input('email'))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'account_type' => ['nullable', 'string', 'in:customer'],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            $user->assignSingleRole('customer');

            Customer::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
        });

        try {
            $emailLogin->sendCode($validated['email'], $request->ip());
        } catch (CodeThrottledException) {
            // The account exists; the code screen lets them ask again once the limit clears.
        }

        $request->session()->put(AuthenticatedSessionController::SESSION_EMAIL, $validated['email']);

        return redirect()->route('login.code')->with('status', __('We emailed you a code to finish creating your account.'));
    }
}

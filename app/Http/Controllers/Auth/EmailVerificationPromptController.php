<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\CodeThrottledException;
use App\Services\Auth\EmailLogin;
use App\Support\BackOfficeMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Accounts created at checkout have an unproven email. Entering an emailed sign-in code proves it.
 */
class EmailVerificationPromptController extends Controller
{
    public function show(Request $request): RedirectResponse|View
    {
        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(BackOfficeMenu::homeUrl($request->user()) ?? route('shop.index'))
                    : view('auth.verify-email');
    }

    public function send(Request $request, EmailLogin $emailLogin): RedirectResponse
    {
        $email = $request->user()->email;

        try {
            $emailLogin->sendCode($email, $request->ip());
        } catch (CodeThrottledException $e) {
            throw ValidationException::withMessages([
                'email' => __('Too many codes requested. Try again in :seconds seconds.', ['seconds' => $e->retryAfterSeconds]),
            ]);
        }

        $request->session()->put(AuthenticatedSessionController::SESSION_EMAIL, EmailLogin::normalizeEmail($email));

        return redirect()->route('login.code')->with('status', __('We emailed you a code.'));
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\CodeThrottledException;
use App\Services\Auth\EmailLogin;
use App\Support\BackOfficeMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Passwordless sign-in: email → emailed six-digit code → session. Also serves the signed one-time link
 * included in order emails for accounts created at checkout.
 */
class AuthenticatedSessionController extends Controller
{
    public const SESSION_EMAIL = 'login.email';

    public const SESSION_REMEMBER = 'login.remember';

    public function __construct(private readonly EmailLogin $emailLogin) {}

    /**
     * Display the email step.
     */
    public function create(Request $request): View
    {
        // Store the referring page as the post-login destination, but only if
        // the auth middleware hasn't already stored an intended URL and the
        // referrer is not the login page itself (avoids infinite loops).
        if (! $request->session()->has('url.intended')) {
            $referer = $request->headers->get('referer');
            if ($referer && ! str_contains($referer, route('login'))) {
                $request->session()->put('url.intended', $referer);
            }
        }

        return view('auth.login');
    }

    /**
     * Email a sign-in code and move to the code step.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        // Local development only: skip the emailed code for existing accounts.
        if (app()->environment('local')) {
            $user = User::where('email', EmailLogin::normalizeEmail($validated['email']))->first();

            if ($user !== null) {
                return $this->signIn($request, $user, $request->boolean('remember'));
            }
        }

        return $this->sendCodeTo($request, $validated['email'], $request->boolean('remember'));
    }

    /**
     * Display the code step.
     */
    public function showCode(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if (! is_string($email)) {
            return redirect()->route('login');
        }

        return view('auth.login-code', ['email' => $email]);
    }

    /**
     * Send another code to the email in progress.
     */
    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if (! is_string($email)) {
            return redirect()->route('login');
        }

        return $this->sendCodeTo($request, $email, (bool) $request->session()->get(self::SESSION_REMEMBER));
    }

    /**
     * Check the code and sign in.
     */
    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);

        $email = $request->session()->get(self::SESSION_EMAIL);

        if (! is_string($email)) {
            return redirect()->route('login');
        }

        $user = $this->emailLogin->verify($email, preg_replace('/\D/', '', (string) $request->input('code')) ?? '');

        if ($user === null) {
            throw ValidationException::withMessages(['code' => __('That code is wrong or has expired.')]);
        }

        $remember = (bool) $request->session()->pull(self::SESSION_REMEMBER);
        $request->session()->forget(self::SESSION_EMAIL);

        return $this->signIn($request, $user, $remember);
    }

    /**
     * Sign in from a signed single-use link.
     */
    public function link(Request $request, User $user): RedirectResponse
    {
        if (! $this->emailLogin->consumeLink((string) $request->query('nonce'))) {
            return redirect()->route('login')->with('status', __('That sign-in link was already used. Enter your email to get a code.'));
        }

        return $this->signIn($request, $user, false);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function sendCodeTo(Request $request, string $email, bool $remember): RedirectResponse
    {
        try {
            $this->emailLogin->sendCode($email, $request->ip());
        } catch (CodeThrottledException $e) {
            throw ValidationException::withMessages([
                'email' => __('Too many codes requested. Try again in :seconds seconds.', ['seconds' => $e->retryAfterSeconds]),
            ]);
        }

        $request->session()->put(self::SESSION_EMAIL, EmailLogin::normalizeEmail($email));
        $request->session()->put(self::SESSION_REMEMBER, $remember);

        return redirect()->route('login.code')->with('status', __('If that email has a Quirka account, a sign-in code is on its way.'));
    }

    private function signIn(Request $request, User $user, bool $remember): RedirectResponse
    {
        Auth::login($user, $remember);

        $request->session()->regenerate();

        // Reaching the inbox proves the address.
        $user->markEmailAsVerified();

        return redirect()->intended(BackOfficeMenu::homeUrl($user) ?? route('shop.index'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Support\ImageFraming;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));

        $disk = Storage::disk(User::profilePhotoDisk());

        if ($request->hasFile('photo')) {
            $previous = $user->profile_photo_path;
            $user->profile_photo_path = $request->file('photo')->store('profile-photos', User::profilePhotoDisk());

            if ($previous) {
                $disk->delete($previous);
            }
        } elseif ($request->boolean('remove_photo') && $user->profile_photo_path) {
            $disk->delete($user->profile_photo_path);
            $user->profile_photo_path = null;
        }

        $user->profile_photo_framing = $user->profile_photo_path && $request->has('photo_framing')
            ? ImageFraming::normalize($request->input('photo_framing'))
            : ($user->profile_photo_path ? $user->profile_photo_framing : null);

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validateWithBag('userDeletion', [
            'confirm_email' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) use ($user) {
                if (mb_strtolower(trim((string) $value)) !== mb_strtolower($user->email)) {
                    $fail(__('Type your account email to confirm.'));
                }
            }],
        ]);

        if ($blocker = $user->accountDeletionBlocker()) {
            return Redirect::back()->withErrors(['confirm_email' => $blocker], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}

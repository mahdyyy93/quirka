<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Artists must have a profile picture before using their workspace; everyone else's is optional.
 */
class EnsureArtistHasProfilePhoto
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isArtist() && ! $user->hasProfilePhoto()) {
            return redirect()
                ->route('profile.edit')
                ->with('status', 'profile-photo-required');
        }

        return $next($request);
    }
}

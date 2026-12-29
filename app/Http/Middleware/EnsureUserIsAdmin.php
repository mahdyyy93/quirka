<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            abort(403, 'Unauthorized access.');
        }

        $user = auth()->user();

        if (
            $user->isAdmin() ||
            $user->can('designs.view') ||
            $user->can('orders.view') ||
            $user->can('customers.view') ||
            $user->can('roles.view') ||
            $user->can('contact-messages.view') ||
            $user->can('artist-applications.index') ||
            $user->can('artist-applications.under-review') ||
            $user->can('artist-applications.approve') ||
            $user->can('artist-applications.reject')
        ) {
            return $next($request);
        }

        abort(403, 'Unauthorized access.');
    }
}

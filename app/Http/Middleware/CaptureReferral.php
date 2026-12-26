<?php

namespace App\Http\Middleware;

use App\Services\Referrals\ReferralAttribution;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns any storefront URL carrying `?ref=<code>` into a referral link.
 */
class CaptureReferral
{
    public function __construct(private readonly ReferralAttribution $referrals) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query->has('ref')) {
            $this->referrals->capture($request);
        }

        return $next($request);
    }
}

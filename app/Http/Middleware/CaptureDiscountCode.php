<?php

namespace App\Http\Middleware;

use App\Models\DiscountCode;
use App\Services\Discounts\DiscountCodes;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers a code shared as a link (`/artists/5?code=SARA10`) so checkout fills it in. Whether the code
 * exists or applies is only decided at checkout.
 */
class CaptureDiscountCode
{
    public function handle(Request $request, Closure $next): Response
    {
        $code = $request->query('code');

        if ($request->isMethod('GET') && is_string($code)) {
            $normalized = DiscountCode::normalize($code);

            if (preg_match(DiscountCode::FORMAT, $normalized) === 1) {
                $request->session()->put(DiscountCodes::SESSION_KEY, $normalized);
            }
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = Auth::guard('customer')->user();

        if ($account === null) {
            return redirect()->guest(route('customer.login'));
        }

        if (! $account->hasVerifiedEmail()) {
            return redirect()->guest(route('customer.verification.notice'));
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\CurrentEmployee;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EmployeeAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // কর্মী মুছে গেলে বা রোল বদলালে সেশন ঠিক করে নেওয়া
        if (CurrentEmployee::syncSession()) {
            return $next($request);
        }

        return redirect(route('calculasLogin'))->with('error', 'Please login to continue');
    }
}

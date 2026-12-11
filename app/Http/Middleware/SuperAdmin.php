<?php

namespace App\Http\Middleware;

use App\Support\CurrentEmployee;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SuperAdmin
{
    /**
     * শুধু Super Admin প্রবেশ করতে পারবে।
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!CurrentEmployee::syncSession()) {
            return redirect(route('calculasLogin'))->with('error', 'Please login to continue');
        }

        if (CurrentEmployee::isSuperAdmin()) {
            return $next($request);
        }

        return redirect(route('home'))->with('error', 'এই পেজ শুধু সুপার অ্যাডমিন দেখতে পারেন।');
    }
}

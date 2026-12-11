<?php

namespace App\Http\Middleware;

use App\Support\CurrentEmployee;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EmployeeAdminAccess
{
    /**
     * Super Admin, General Admin ও Manager প্রবেশ করতে পারবে।
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!CurrentEmployee::syncSession()) {
            return redirect(route('calculasLogin'))->with('error', 'Please login to continue');
        }

        if (in_array(CurrentEmployee::role(), [CurrentEmployee::SUPER_ADMIN, CurrentEmployee::GENERAL_ADMIN, CurrentEmployee::MANAGER], true)) {
            return $next($request);
        }

        return redirect(route('home'))->with('error', 'এই পেজ দেখার অনুমতি আপনার নেই।');
    }
}

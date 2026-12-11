<?php

namespace App\Providers;

use App\Models\ServerConfig;
use App\Support\CurrentEmployee;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $serverData = null;
        $serverLoaded = false;

        view()->composer('*', function ($view) use (&$serverData, &$serverLoaded) {
            $employee = CurrentEmployee::get();
            $employee_id = $employee?->id;

            if (!$serverLoaded && !empty($employee_id)) {
                $serverLoaded = true;
                if (Schema::hasTable('server_configs')) {
                    $query = ServerConfig::where('employee_id', $employee_id);
                    if (!empty($employee->creator)) {
                        $query->orWhere('employee_id', $employee->creator);
                    }
                    // একটি আউটলেটের জন্য একটি কনফিগারেশন: না পেলে প্রথমটি ব্যবহার
                    $serverData = $query->first() ?? ServerConfig::first();
                }
            }

            $view->with(['serverData' => $serverData, 'employee' => $employee, 'employee_id' => $employee_id]);
        });
    }
}

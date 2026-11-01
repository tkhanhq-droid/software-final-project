<?php

namespace App\Providers;

use App\Models\PhongBan;
use App\Policies\PhongBanPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        Gate::policy(PhongBan::class, PhongBanPolicy::class);
        \Illuminate\Support\Facades\View::composer('layouts.app', function ($view) {
            $view->with('tenDonVi',auth()->check()?\App\Services\NghiepVu::setting('company_name'):'DHKN');
            $view->with('thongBaoChuaDoc',auth()->check()?\Illuminate\Support\Facades\DB::table('employee_notifications')->where('employee_id',auth()->id())->whereNull('read_at')->count():0);
        });

        // Chặn đổi liên tục email để vượt qua giới hạn theo tài khoản.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(30)->by($request->ip())
        );
    }
}

<?php

use App\Http\Middleware\KiemTraNhanVienHoatDong;
use App\Http\Middleware\KiemTraVaiTro;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel 12 đăng ký alias middleware ở đây.
        $middleware->alias([
            'employee.active' => KiemTraNhanVienHoatDong::class,
            'role' => KiemTraVaiTro::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

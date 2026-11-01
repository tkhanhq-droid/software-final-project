<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class KiemTraNhanVienHoatDong
{
    public function handle(Request $request, Closure $next): Response
    {
        // Route phải chạy auth trước middleware này.
        $nhanVien = $request->user();
        $lanHoatDongCuoi = $request->session()->get('last_activity_at');
        $thoiGianCho = (int) config('hr.idle_timeout_minutes') * 60;
        $daHetHan = $lanHoatDongCuoi !== null && now()->timestamp - (int) $lanHoatDongCuoi >= $thoiGianCho;
        $daDoiQuyen = $request->session()->has(Auth::guard()->getName())
            && (int) $request->session()->get('auth_version', 0) !== (int) $nhanVien?->auth_version;

        if (! $nhanVien || $nhanVien->status !== 'ACTIVE' || $daHetHan || $daDoiQuyen) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => ($daHetHan || $daDoiQuyen)
                    ? 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại.'
                    : 'Tài khoản không còn hoạt động. Vui lòng liên hệ HR.',
            ]);
        }

        // Kiểm tra mỗi request để tài khoản bị khóa không tiếp tục dùng session cũ.
        $request->session()->put('last_activity_at', now()->timestamp);

        return $next($request);
    }
}

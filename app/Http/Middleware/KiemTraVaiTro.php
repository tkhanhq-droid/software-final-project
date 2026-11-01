<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KiemTraVaiTro
{
    public function handle(Request $request, Closure $next, string ...$danhSachVaiTro): Response
    {
        // Dấu ... cho phép một route chấp nhận nhiều vai trò.
        // Ẩn menu chỉ giúp giao diện gọn; kiểm tra ở đây mới bảo vệ URL thực sự.
        abort_unless($request->user()?->coVaiTro(...$danhSachVaiTro), 403);

        return $next($request);
    }
}

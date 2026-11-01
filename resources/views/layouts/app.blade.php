<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Không gian làm việc') · HR Payroll</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}"><script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body class="@auth workspace @else guest @endauth">
<a class="skip-link" href="#main">Đến nội dung chính</a>
@auth
<aside class="sidebar" id="sidebar">
<a class="brand" href="{{ route('dashboard') }}"><span class="brand-icon">H</span> {{ $tenDonVi }}.</a>
<p class="nav-label">KHÔNG GIAN CỦA BẠN</p>
<nav aria-label="Điều hướng cá nhân">
@foreach(['dashboard' => ['◫', 'Tổng quan'], 'profile' => ['◉', 'Hồ sơ của tôi'], 'portal.attendance' => ['▦', 'Chấm công'], 'portal.leave.index' => ['◇', 'Nghỉ phép'], 'portal.payslips.index' => ['▤', 'Phiếu lương'], 'portal.notifications' => ['◌', 'Thông báo']] as $route => [$icon, $label])
<a href="{{ route($route) }}" @if(request()->routeIs($route) || ($route === 'dashboard' && request()->routeIs('*.dashboard')) || ($route === 'portal.leave.index' && request()->routeIs('portal.leave.*')) || ($route === 'portal.payslips.index' && request()->routeIs('portal.payslips.*'))) aria-current="page" @endif><span aria-hidden="true">{{ $icon }}</span>{{ $label }}@if($route==='portal.notifications' && $thongBaoChuaDoc)<span class="tag">{{ $thongBaoChuaDoc }}</span>@endif</a>
@endforeach
</nav>
@if(auth()->user()->coVaiTro(\App\Models\VaiTro::HR))
<p class="nav-label">QUẢN TRỊ NHÂN SỰ</p><nav aria-label="Quản trị nhân sự">
@foreach(['hr.employees.index' => ['♧', 'Nhân viên', 'hr.employees.*'], 'hr.departments.index' => ['▥', 'Phòng ban', 'hr.departments.*'], 'hr.attendance' => ['▦', 'Công toàn công ty', 'hr.attendance*'], 'hr.leave' => ['◇', 'Đơn nghỉ phép', 'hr.leave*'], 'hr.reports' => ['▤', 'Báo cáo', 'hr.reports']] as $route => [$icon, $label, $pattern])
<a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif><span aria-hidden="true">{{ $icon }}</span>{{ $label }}</a>
@endforeach</nav>
@elseif(auth()->user()->coVaiTro(\App\Models\VaiTro::PAYROLL))
<p class="nav-label">QUẢN TRỊ TIỀN LƯƠNG</p><nav aria-label="Quản trị tiền lương"><a href="{{ route('payroll.payrolls') }}" @if(request()->routeIs('payroll.payrolls*')) aria-current="page" @endif><span aria-hidden="true">▥</span>Bảng lương</a><a href="{{ route('payroll.accounts') }}" @if(request()->routeIs('payroll.accounts*')) aria-current="page" @endif><span aria-hidden="true">◉</span>Tài khoản</a><a href="{{ route('payroll.permissions') }}" @if(request()->routeIs('payroll.permissions')) aria-current="page" @endif><span aria-hidden="true">◇</span>Vai trò & phân quyền</a><a href="{{ route('payroll.settings') }}" @if(request()->routeIs('payroll.settings')) aria-current="page" @endif><span aria-hidden="true">⚙</span>Cấu hình hệ thống</a><a href="{{ route('payroll.logs') }}" @if(request()->routeIs('payroll.logs')) aria-current="page" @endif>◷ Nhật ký thao tác</a></nav>
@endif
<div class="sidebar-foot"><span class="status-dot"></span> Không gian nội bộ<br><small>Nhân sự & tiền lương</small></div>
</aside><div class="workspace-body">
<header class="workspace-header"><button type="button" class="secondary menu-toggle" aria-expanded="false" aria-controls="sidebar">☰ Menu</button><span class="breadcrumb">Không gian làm việc <span>/</span> <strong>@yield('title', 'Tổng quan')</strong></span><div class="account"><span class="avatar">{{ mb_substr(auth()->user()->full_name, 0, 1) }}</span><div><strong>{{ auth()->user()->full_name }}</strong><small>{{ auth()->user()->vaiTro?->name }}</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="secondary" type="submit">Đăng xuất</button></form></div></header>
@else
<header class="guest-header"><a class="brand" href="{{ route('login') }}"><span class="brand-icon">H</span> DHKN.</a><span>Nhân sự & tiền lương</span></header>
@endauth
<main id="main" class="shell">
@if(session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert"><strong>Vui lòng kiểm tra dữ liệu.</strong><ul>@foreach($errors->all() as $loi)<li>{{ $loi }}</li>@endforeach</ul></div>@endif
@yield('content')
<footer class="page-footer">HR Payroll <span>•</span> Kết nối con người, đơn giản công việc.</footer>
</main>@auth </div> @endauth
</body></html>

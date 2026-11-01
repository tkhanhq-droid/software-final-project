@extends('layouts.app')
@section('title', 'Tổng quan')
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ $khuVuc === 'employee' ? 'Cổng nhân viên' : 'Trung tâm quản trị' }} / {{ now()->format('d.m.Y') }}</p><h1>Xin chào, {{ auth()->user()->full_name }}!</h1><p class="muted">Thông tin công việc và các yêu cầu gần đây.</p></div><a class="button" href="{{ route('portal.leave.create') }}">＋ Tạo đơn nghỉ phép</a></div>
<section class="welcome-banner"><div><span class="light-label">NHÂN SỰ VÀ TIỀN LƯƠNG</span><h2>Chấm công, nghỉ phép<br>và phiếu lương</h2><p>Xem bảng công, theo dõi đơn nghỉ và tra cứu lương trong menu bên trái.</p><a href="{{ route('profile') }}">Xem hồ sơ cá nhân ↗</a></div><div class="banner-art" aria-hidden="true"><div class="art-orbit"></div><div class="art-card"><span>HR / PAYROLL</span><strong>Nhân sự<br>Tiền lương</strong><div class="art-bars"><i></i><i></i><i></i><i></i><i></i></div></div><div class="art-star">✳</div></div></section>
<div class="stats section">
@if($khuVuc === 'hr')
<a class="panel stat" href="{{ route('hr.employees.index') }}"><span>Tổng nhân viên</span><strong>{{ $tongNhanVien }}</strong><small>Xem hồ sơ nhân sự ↗</small></a>
<a class="panel stat" href="{{ route('hr.departments.index') }}"><span>Phòng ban</span><strong>{{ $tongPhongBan }}</strong><small>Cơ cấu tổ chức ↗</small></a>
<a class="panel stat" href="{{ route('hr.leave', ['status' => 'PENDING']) }}"><span>Đơn chờ duyệt</span><strong>{{ $donChoDuyet }}</strong><small>Theo dõi yêu cầu nghỉ phép ↗</small></a>
@elseif($khuVuc === 'payroll')
<a class="panel stat" href="{{ route('payroll.payrolls') }}"><span>Bản ghi lương</span><strong>{{ $soBangLuong }}</strong><small>Xem bảng lương theo tháng ↗</small></a>
<a class="panel stat" href="{{ route('payroll.payrolls') }}"><span>Bản nháp</span><strong>{{ $soBanNhap }}</strong><small>Chưa phát hành cho nhân viên</small></a>
<div class="panel stat"><span>Vai trò của bạn</span><strong class="text-metric">Payroll</strong><small>Quản trị tiền lương</small></div>
@else
<a class="panel stat" href="{{ route('portal.attendance') }}"><span>Giờ công tháng {{ now()->format('m') }}</span><strong>{{ number_format($gioThangNay, 1) }} <em>giờ</em></strong><small>Xem bảng công của bạn ↗</small></a>
<a class="panel stat" href="{{ route('portal.leave.index') }}"><span>Đơn đang chờ duyệt</span><strong>{{ $donCuaToi }}</strong><small>Theo dõi trạng thái nghỉ phép ↗</small></a>
<a class="panel stat" href="{{ route('portal.payslips.index') }}"><span>Phiếu lương gần nhất</span><strong class="text-metric">{{ $phieuMoi ? sprintf('%02d/%d', $phieuMoi->period_month, $phieuMoi->period_year) : 'Chưa có' }}</strong><small>Xem chi tiết thu nhập ↗</small></a>
@endif
</div>
<div class="dashboard-columns section"><section class="panel"><div class="section-heading"><h2>{{ $khuVuc === 'hr' ? 'Hồ sơ mới nhất' : 'Đơn nghỉ gần đây' }}</h2><span class="tag">Cập nhật từ hệ thống</span></div>
@if($khuVuc === 'hr')
@foreach($nhanVienMoi as $nv)<div class="activity"><span class="avatar">{{ mb_substr($nv->full_name, 0, 1) }}</span><div><a href="{{ route('hr.employees.show', $nv) }}">{{ $nv->full_name }}</a><small>{{ $nv->position }} · {{ $nv->phongBan?->name ?? 'Chưa phân phòng' }}</small></div><span class="badge {{ $nv->status === 'INACTIVE' ? 'inactive' : '' }}">{{ $nv->status === 'ACTIVE' ? 'Đang làm việc' : 'Ngừng hoạt động' }}</span></div>@endforeach
@else
@forelse($donGanDay as $don)<div class="activity"><span class="date-tile">{{ $don->start_date->format('d') }}<small>TH {{ $don->start_date->format('m') }}</small></span><div><strong>{{ \App\Models\DonNghiPhep::LOAI[$don->leave_type] ?? $don->leave_type }}</strong><small>{{ $don->start_date->format('d/m') }} – {{ $don->end_date->format('d/m/Y') }}</small></div><span class="badge {{ strtolower($don->status) }}">{{ \App\Models\DonNghiPhep::TRANG_THAI[$don->status] }}</span></div>@empty<p class="empty">Bạn chưa có đơn nghỉ phép. Khi gửi đơn, trạng thái sẽ xuất hiện tại đây.</p>@endforelse
@endif
</section><section class="panel quick-links"><p class="eyebrow">Truy cập nhanh</p><h2>Công việc của bạn</h2><a href="{{ route('portal.attendance') }}">Bảng công cá nhân <span>↗</span></a><a href="{{ route('portal.payslips.index') }}">Phiếu lương đã phát hành <span>↗</span></a><a href="{{ route('profile') }}">Thông tin tài khoản <span>↗</span></a><div class="help-card"><strong>Cần điều chỉnh thông tin?</strong><p>Liên hệ bộ phận nhân sự để được hỗ trợ cập nhật hồ sơ và bảng công.</p></div></section></div>
@endsection

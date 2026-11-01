@extends('layouts.app')
@section('title', 'Hồ sơ của tôi')
@section('content')
    <p class="eyebrow">Thông tin cá nhân</p>
    <h1>Hồ sơ của tôi</h1>
    <p class="muted">Liên hệ HR nếu thông tin của bạn cần được điều chỉnh.</p>
    <section class="panel">
        <dl class="details">
            <div><dt>Mã nhân viên</dt><dd>{{ $nhanVien->employee_code }}</dd></div>
            <div><dt>Họ tên</dt><dd>{{ $nhanVien->full_name }}</dd></div>
            <div><dt>Email</dt><dd>{{ $nhanVien->email }}</dd></div>
            <div><dt>Phòng ban</dt><dd>{{ $nhanVien->phongBan?->name ?? 'Chưa phân phòng ban' }}</dd></div>
            <div><dt>Chức vụ</dt><dd>{{ $nhanVien->position ?? 'Chưa cập nhật' }}</dd></div>
            <div><dt>Ngày vào làm</dt><dd>{{ $nhanVien->hire_date?->format('d/m/Y') ?? 'Chưa cập nhật' }}</dd></div>
            <div><dt>Vai trò hệ thống</dt><dd>{{ $nhanVien->vaiTro?->name ?? 'Chưa cấp quyền' }}</dd></div>
            <div><dt>Trạng thái</dt><dd>{{ $nhanVien->status === 'ACTIVE' ? 'Đang làm việc' : 'Ngừng hoạt động' }}</dd></div>
        </dl>
    </section>
<form class="panel section" method="POST" action="{{ route('profile.password') }}">@csrf @method('PUT')<h2>Đổi mật khẩu</h2><div class="grid"><div class="field"><label for="current_password">Mật khẩu hiện tại</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div><div class="field"><label for="password">Mật khẩu mới</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></div><div class="field"><label for="password_confirmation">Xác nhận mật khẩu mới</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div></div><button>Đổi mật khẩu</button></form>
@endsection

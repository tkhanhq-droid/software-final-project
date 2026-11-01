@extends('layouts.app')
@section('title', 'Chi tiết nhân viên')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Quản trị / Hồ sơ nhân sự</p><h1>{{ $nhanVien->full_name }}</h1><p class="muted">{{ $nhanVien->employee_code }} · {{ $nhanVien->position }}</p></div><div class="actions"><a href="{{ route('hr.employees.index') }}">← Danh sách</a>@if($nhanVien->coVaiTro(\App\Models\VaiTro::NHAN_VIEN))<a class="button" href="{{ route('hr.employees.edit', $nhanVien) }}">Cập nhật hồ sơ</a>@endif</div></div>
<section class="panel"><h2>Thông tin nhân viên</h2><dl class="details"><div><dt>Email</dt><dd>{{ $nhanVien->email }}</dd></div><div><dt>Phòng ban</dt><dd>{{ $nhanVien->phongBan?->name ?? 'Chưa phân phòng' }}</dd></div><div><dt>Ngày vào làm</dt><dd>{{ $nhanVien->hire_date?->format('d/m/Y') ?? 'Chưa cập nhật' }}</dd></div><div><dt>Lương cơ bản</dt><dd>{{ number_format($nhanVien->base_salary, 0, ',', '.') }} ₫</dd></div><div><dt>Vai trò</dt><dd>{{ $nhanVien->vaiTro?->name }}</dd></div><div><dt>Trạng thái</dt><dd>{{ $nhanVien->status === 'ACTIVE' ? 'Đang làm việc' : 'Ngừng hoạt động' }}</dd></div></dl></section>
@endsection

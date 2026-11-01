@extends('layouts.app')
@section('title','Quản lý tài khoản')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Admin / Tài khoản</p><h1>{{ $nv->full_name }}</h1><p class="muted">{{ $nv->email }} · {{ $nv->employee_code }}</p></div><a href="{{ route('payroll.accounts') }}">← Danh sách</a></div>
<form class="panel" method="POST" action="{{ route('payroll.accounts.update',$nv) }}" data-confirm="Xác nhận cập nhật quyền, trạng thái và mật khẩu nếu đã nhập?">@csrf @method('PUT')
<div class="grid"><div class="field"><label for="role_id">Vai trò</label><select id="role_id" name="role_id" required>@foreach($vaiTro as $role)<option value="{{ $role->id }}" @selected(old('role_id',$nv->role_id)==$role->id)>{{ $role->name }}</option>@endforeach</select></div>
<div class="field"><label for="status">Trạng thái</label><select id="status" name="status"><option value="ACTIVE" @selected(old('status',$nv->status)==='ACTIVE')>Hoạt động</option><option value="INACTIVE" @selected(old('status',$nv->status)==='INACTIVE')>Khóa tài khoản</option></select></div>
<div class="field"><label for="password">Mật khẩu mới (để trống nếu giữ nguyên)</label><input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password"></div>
<div class="field"><label for="password_confirmation">Xác nhận mật khẩu mới</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"></div></div>
<p class="hint">Luôn giữ ít nhất một HR và một Admin đang hoạt động. Thay đổi quyền hoặc mật khẩu yêu cầu tài khoản đăng nhập lại.</p><button>Lưu tài khoản</button></form>
@endsection

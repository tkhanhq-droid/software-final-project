@extends('layouts.app')
@section('title', $phongBan->exists ? 'Sửa phòng ban' : 'Thêm phòng ban')
@section('content')
    <p class="eyebrow">Quản lý nhân sự</p>
    <h1>{{ $phongBan->exists ? 'Sửa phòng ban' : 'Thêm phòng ban' }}</h1>
    <p class="muted">Mã phòng ban là duy nhất. Các trường bên dưới đều bắt buộc.</p>
    <div class="panel form-panel">
        <form method="POST" action="{{ $phongBan->exists ? route('hr.departments.update', $phongBan) : route('hr.departments.store') }}">
            @csrf
            {{-- HTML chỉ gửi GET/POST; @method giúp Laravel nhận đây là PUT. --}}
            @if($phongBan->exists) @method('PUT') @endif
            <div class="field">
                <label for="code">Mã phòng ban</label>
                <input id="code" name="code" value="{{ old('code', $phongBan->code) }}" maxlength="20" required aria-describedby="code-hint @error('code') code-error @enderror" @error('code') aria-invalid="true" @enderror>
                <p class="hint" id="code-hint">Tối đa 20 ký tự: chữ, số, dấu - hoặc _. Chữ thường được đổi thành chữ hoa.</p>
                @error('code') <p class="error" id="code-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="field">
                <label for="name">Tên phòng ban</label>
                <input id="name" name="name" value="{{ old('name', $phongBan->name) }}" maxlength="100" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name') <p class="error" id="name-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="field">
                <label for="status">Trạng thái</label>
                <select id="status" name="status" required @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                    <option value="ACTIVE" @selected(old('status', $phongBan->status) === 'ACTIVE')>Hoạt động</option>
                    <option value="INACTIVE" @selected(old('status', $phongBan->status) === 'INACTIVE')>Ngừng hoạt động</option>
                </select>
                <p class="hint">Ngừng hoạt động vẫn giữ lại phòng ban và nhân viên đã liên kết.</p>
                @error('status') <p class="error" id="status-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="actions"><button type="submit">{{ $phongBan->exists ? 'Lưu thay đổi' : 'Tạo phòng ban' }}</button><a class="button secondary" href="{{ route('hr.departments.index') }}">Hủy</a></div>
        </form>
    </div>
@endsection

@extends('layouts.app')
@section('title', 'Điều chỉnh chấm công')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">HR / Chấm công</p><h1>Bổ sung hoặc điều chỉnh công</h1><p class="muted">Chọn nhân viên và ngày để xem dữ liệu hiện có trước khi điều chỉnh.</p></div>
    <a href="{{ route('hr.attendance', ['date' => $ngay]) }}">← Bảng công</a>
</div>
<form class="panel" method="GET" action="{{ route('hr.attendance.edit') }}">
    <div class="grid">
        <div class="field">
            <label for="employee_id">Nhân viên</label>
            <select id="employee_id" name="employee_id" required>
                <option value="">Chọn nhân viên</option>
                @foreach($nhanVien as $nv)
                    <option value="{{ $nv->id }}" @selected($nhanVienChon?->id === $nv->id)>{{ $nv->employee_code }} · {{ $nv->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="date">Ngày công</label>
            <input id="date" type="date" name="date" value="{{ $ngay }}" max="{{ now()->toDateString() }}" required>
        </div>
    </div>
    <button type="submit">Tải dữ liệu công</button>
</form>
@if($nhanVienChon)
<form class="panel section" method="POST" action="{{ route('hr.attendance.store') }}">
    @csrf
    {{-- Cặp nhân viên/ngày đã tải giữ cố định trong form lưu. Đổi lựa chọn ở trên rồi tải lại. --}}
    <input type="hidden" name="employee_id" value="{{ $nhanVienChon->id }}">
    <input type="hidden" name="work_date" value="{{ $ngay }}">
    <h2>{{ $nhanVienChon->employee_code }} · {{ $nhanVienChon->full_name }}</h2>
    <p>Ngày công: <strong>{{ \Carbon\Carbon::parse($ngay)->format('d/m/Y') }}</strong></p>
    @if($banGhi)
        <p class="notice">Đã có bản ghi: {{ $banGhi->check_in?->format('H:i') ?? 'Thiếu giờ vào' }} → {{ $banGhi->check_out?->format('H:i') ?? 'Chưa chấm ra' }}. Kiểm tra giờ trước khi lưu.</p>
    @else
        <p class="hint">Chưa có bản ghi cho ngày này. Nhập giờ thực tế để bổ sung công.</p>
    @endif
    <div class="grid">
        @foreach(['check_in' => 'Giờ vào', 'check_out' => 'Giờ ra'] as $ten => $nhan)
        <div class="field">
            <label for="{{ $ten }}">{{ $nhan }}</label>
            <input id="{{ $ten }}" name="{{ $ten }}" type="time" value="{{ old($ten, $banGhi?->{$ten}?->format('H:i')) }}" required @error($ten) aria-invalid="true" aria-describedby="{{ $ten }}-error" @enderror>
            @error($ten)<p class="error" id="{{ $ten }}-error">{{ $message }}</p>@enderror
        </div>
        @endforeach
    </div>
    <div class="field">
        <label for="reason">Lý do điều chỉnh</label>
        <textarea id="reason" name="reason" minlength="3" maxlength="1000" required @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror>{{ old('reason') }}</textarea>
        @error('reason')<p class="error" id="reason-error">{{ $message }}</p>@enderror
    </div>
    <p class="hint">Một ca trong cùng ngày; tổng giờ ghi nhận là khoảng thời gian giữa giờ vào và giờ ra. Lương theo quy tắc mới chỉ tính giờ trong ca và loại nghỉ trưa. Ngày thuộc kỳ lương đã chốt không được sửa. Mọi thay đổi đều lưu người thực hiện và lý do.</p>
    <button type="submit">Lưu công</button>
</form>
@else
<p class="hint section">Chọn nhân viên, ngày công và bấm “Tải dữ liệu công” để bắt đầu.</p>
@endif
@endsection

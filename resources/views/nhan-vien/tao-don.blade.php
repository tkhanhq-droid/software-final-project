@extends('layouts.app')
@section('title', 'Tạo đơn nghỉ phép')
@section('content')
@php($ngaySomNhat = max(now()->toDateString(), auth()->user()->hire_date?->toDateString() ?? now()->toDateString()))
<p class="eyebrow">Nghỉ phép / Đơn mới</p><h1>Tạo đơn nghỉ phép</h1><p class="muted">Điền thời gian và lý do nghỉ để gửi yêu cầu đến bộ phận nhân sự.</p>
@include('partials.so-du-phep')
<div class="dashboard-columns section"><section class="panel"><form method="POST" action="{{ route('portal.leave.store') }}">@csrf
<div class="field"><label for="leave_type">Loại nghỉ *</label><select id="leave_type" name="leave_type" required>@foreach(\App\Models\DonNghiPhep::LOAI as $giaTri => $nhan)<option value="{{ $giaTri }}" @selected(old('leave_type') === $giaTri)>{{ $nhan }}</option>@endforeach</select></div>
<div class="grid">@foreach(['start_date' => 'Từ ngày', 'end_date' => 'Đến ngày'] as $ten => $nhan)<div class="field"><label for="{{ $ten }}">{{ $nhan }} *</label><input type="date" name="{{ $ten }}" id="{{ $ten }}" value="{{ old($ten) }}" min="{{ $ngaySomNhat }}" required @error($ten) aria-invalid="true" aria-describedby="{{ $ten }}-error" @enderror>@error($ten)<p id="{{ $ten }}-error" class="error">{{ $message }}</p>@enderror</div>@endforeach</div>
<p class="hint">Ngày nghỉ sớm nhất: {{ \Carbon\Carbon::parse($ngaySomNhat)->format('d/m/Y') }} (không trước hôm nay hoặc ngày vào làm).</p>
<div class="field"><label for="reason">Lý do xin nghỉ *</label><textarea id="reason" name="reason" rows="5" maxlength="1000" required placeholder="Mô tả ngắn gọn lý do xin nghỉ…">{{ old('reason') }}</textarea>@error('reason')<p class="error">{{ $message }}</p>@enderror<p class="hint">Tối đa 1.000 ký tự.</p></div>
<div class="actions"><button>Gửi đơn nghỉ phép</button><a class="button secondary" href="{{ route('portal.leave.index') }}">Hủy</a></div></form></section><aside class="panel"><p class="eyebrow">Trước khi gửi</p><h2>Một vài lưu ý</h2><ol class="guidance"><li>Chọn ngày bắt đầu từ hôm nay.</li><li>Khoảng ngày không trùng với đơn chờ hoặc đã duyệt.</li><li>Đơn mới có trạng thái “Chờ duyệt”, chưa trừ phép.</li><li>Tính ngày làm việc từ thứ Hai–thứ Sáu, chưa loại ngày lễ.</li><li>Đơn qua năm mới được chia số ngày cho từng năm.</li><li>HR chỉ duyệt phép năm khi đủ số dư.</li></ol><p class="hint">Gửi đơn chưa đồng nghĩa được chấp thuận nghỉ. Vui lòng theo dõi phản hồi từ HR.</p></aside></div>
@endsection

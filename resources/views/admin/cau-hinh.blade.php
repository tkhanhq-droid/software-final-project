@extends('layouts.app')
@section('title','Cấu hình hệ thống')
@section('content')
<p class="eyebrow">Admin / Thiết lập</p><h1>Cấu hình hệ thống</h1>
<form class="panel" method="POST" action="{{ route('payroll.settings.update') }}">@csrf @method('PUT')
<div class="field"><label for="company_name">Tên đơn vị</label><input id="company_name" name="company_name" maxlength="100" value="{{ old('company_name',$settings['company_name']) }}" required></div>
<h2>Lịch làm việc và thưởng chuyên cần</h2>
<p>Thứ Hai–thứ Sáu. Ngày công chuẩn được đếm theo lịch từng tháng; không chia cố định cho 26 ngày.</p>
<div class="grid">
@foreach(['shift_start'=>'Bắt đầu ca','break_start'=>'Bắt đầu nghỉ trưa','break_end'=>'Kết thúc nghỉ trưa','shift_end'=>'Kết thúc ca'] as $key=>$label)
<div class="field"><label for="{{ $key }}">{{ $label }}</label><input type="time" id="{{ $key }}" name="{{ $key }}" value="{{ old($key,$settings[$key]) }}" required></div>
@endforeach
<div class="field"><label for="attendance_bonus">Thưởng chuyên cần / tháng (VND)</label><input type="number" id="attendance_bonus" name="attendance_bonus" min="0" max="99999999999" step="0.01" value="{{ old('attendance_bonus',$settings['attendance_bonus']) }}" required><p class="hint">Nhập 0 để tắt thưởng. Thưởng khác được nhập riêng trên bảng lương.</p></div>
</div>
<p class="hint">Tổng giờ thường từ 1 đến 8 giờ/ngày, không gồm nghỉ trưa. Chỉ tính thời gian trong ca; chưa tính tăng ca. Thưởng chuyên cần được xét sau khi tháng kết thúc, khi nhân viên làm đủ kỳ và không thiếu công hưởng lương. Phép năm đã duyệt vẫn được hưởng lương và bảo toàn chuyên cần; nghỉ không lương, nghỉ ốm hoặc thiếu công không đạt điều kiện thưởng.</p>
<p class="notice">Cấu hình áp dụng cho kỳ tạo mới. Với kỳ đang mở, vào Bảng lương → “Áp dụng cấu hình hiện tại & tính lại”. Kỳ đã chốt giữ nguyên chính sách và số tiền.</p>
<button>Lưu cấu hình</button></form>
<section class="panel section"><h2>Phạm vi áp dụng</h2><p>12 ngày phép năm; không cộng dồn sang năm sau. HR duyệt và hủy phép để cập nhật số dư. Không sửa công/phép thuộc kỳ đã chốt.</p><p class="hint">Chính sách của bài làm áp dụng lịch thứ Hai–thứ Sáu. Chưa có lịch lễ/nghỉ bù, ca đêm, tăng ca hoặc tính trợ cấp ốm đau từ BHXH. Thuế và bảo hiểm vẫn nhập riêng sau đối chiếu; không tự tính theo luật.</p><p class="hint">Múi giờ: {{ config('app.timezone') }} · Tiền tệ: VND</p></section>
@endsection

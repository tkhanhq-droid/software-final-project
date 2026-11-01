@extends('layouts.app')
@section('title','Cấu hình hệ thống')
@section('content')
<p class="eyebrow">Admin / Thiết lập</p><h1>Cấu hình hệ thống</h1><form class="panel" method="POST" action="{{ route('payroll.settings.update') }}">@csrf @method('PUT')
<div class="field"><label for="company_name">Tên đơn vị</label><input id="company_name" name="company_name" maxlength="100" value="{{ old('company_name',$settings['company_name']) }}" required></div>
<div class="grid"><div class="field"><label for="standard_days">Số ngày công chuẩn / tháng</label><input id="standard_days" name="standard_days" type="number" min="1" max="31" value="{{ old('standard_days',$settings['standard_days']) }}" required></div><div class="field"><label for="hours_per_day">Số giờ / ngày công</label><input id="hours_per_day" name="hours_per_day" type="number" min="1" max="12" step="0.01" value="{{ old('hours_per_day',$settings['hours_per_day']) }}" required></div></div>
<p class="hint">Thông số được sao chép khi tạo kỳ lương mới; không làm thay đổi kỳ đã có. Chỉ tính công từ thứ Hai đến thứ Sáu, tối đa một ngày công/ngày. Phép năm đã duyệt được hưởng lương; nghỉ ốm và nghỉ không lương không cộng công trong công thức minh họa này.</p><button>Lưu cấu hình</button></form>
<section class="panel section"><h2>Quy tắc nghỉ phép</h2><p>12 ngày phép năm; không cộng dồn sang năm sau. Nhân viên tự hủy đơn chờ; HR hủy đơn đã duyệt để hoàn phép. Không sửa công/phép thuộc kỳ lương đã chốt.</p><p class="hint">Múi giờ: {{ config('app.timezone') }} · Tiền tệ: VND</p></section>
@endsection

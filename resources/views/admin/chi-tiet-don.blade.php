@extends('layouts.app')
@section('title', 'Xử lý đơn nghỉ phép')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Quản trị / Nghỉ phép / Đơn #{{ $don->id }}</p><h1>Xử lý đơn nghỉ phép</h1><p class="muted">{{ $don->nhanVien->full_name }} · {{ $don->nhanVien->employee_code }}</p></div><a href="{{ route('hr.leave') }}">← Danh sách đơn</a></div>
<section class="panel"><div class="section-heading"><h2>Thông tin đơn #{{ $don->id }}</h2><span class="badge {{ strtolower($don->status) }}">{{ \App\Models\DonNghiPhep::TRANG_THAI[$don->status] }}</span></div>
<dl class="details"><div><dt>Loại nghỉ</dt><dd>{{ \App\Models\DonNghiPhep::LOAI[$don->leave_type] ?? $don->leave_type }}</dd></div><div><dt>Phòng ban</dt><dd>{{ $don->nhanVien->phongBan?->name ?? 'Chưa phân phòng' }}</dd></div><div><dt>Từ ngày</dt><dd>{{ $don->start_date->format('d/m/Y') }}</dd></div><div><dt>Đến ngày</dt><dd>{{ $don->end_date->format('d/m/Y') }}</dd></div><div><dt>Ngày làm việc xin nghỉ</dt><dd>{{ $don->soNgayTheoNam->sum('days') }} ngày</dd></div><div><dt>Phân bổ theo năm</dt><dd>@forelse($don->soNgayTheoNam as $phanBo){{ $phanBo->year }}: {{ $phanBo->days }} ngày{{ !$loop->last ? '; ' : '' }}@empty Không có ngày làm việc @endforelse</dd></div></dl><h2 class="section">Lý do xin nghỉ</h2><p class="leave-reason">{{ $don->reason }}</p></section>
@foreach($soDuTheoNam as $soDu) @include('partials.so-du-phep') @endforeach
<section class="panel section"><h2>Kết quả xử lý</h2>
@if($don->status === 'PENDING' && $don->employee_id !== auth()->id())
<form method="POST" action="{{ route('hr.leave.review', $don) }}" data-review-confirm>@csrf @method('PUT')
<div class="field"><label for="decision">Quyết định *</label><select name="decision" id="decision" required><option value="">Chọn quyết định</option><option value="APPROVED" @selected(old('decision') === 'APPROVED')>Duyệt đơn</option><option value="REJECTED" @selected(old('decision') === 'REJECTED')>Từ chối</option></select></div>
<div class="field"><label for="review_note">Ghi chú / lý do từ chối</label><textarea name="review_note" id="review_note" rows="3" maxlength="1000" aria-describedby="note-help">{{ old('review_note') }}</textarea><p class="hint" id="note-help">Bắt buộc khi từ chối. Nhân viên sẽ thấy nội dung này.</p></div>
<button type="submit">Xác nhận xử lý</button><p class="hint section">Khi duyệt phép năm, hệ thống kiểm tra số dư và trừ đúng số ngày làm việc của từng năm. Đơn đã xử lý không được duyệt lại.</p>
</form>
@elseif($don->status === 'PENDING')
<p class="notice">Bạn không được tự xử lý đơn của mình. Một tài khoản HR khác cần duyệt đơn này.</p>
@else
@include('partials.ket-qua-don')
@endif
</section>
@if(in_array($don->status,['PENDING','APPROVED']) && $don->employee_id!==auth()->id())<section class="panel section"><h2>Hủy đơn / hoàn phép</h2><form method="POST" action="{{ route('hr.leave.cancel',$don) }}" data-confirm="Hủy đơn này? Phép năm đã duyệt sẽ được hoàn lại.">@csrf<div class="field"><label for="cancel_reason">Lý do hủy</label><textarea id="cancel_reason" name="reason" minlength="3" maxlength="1000" required>{{ old('reason') }}</textarea></div><button class="secondary">Hủy đơn và cập nhật số dư</button></form></section>@endif
@endsection

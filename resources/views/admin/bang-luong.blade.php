@extends('layouts.app')
@section('title', 'Bảng lương')
@section('content')
@php($nhanTrangThai=['DRAFT'=>'Cần tính lương','CALCULATED'=>'Đã tính','REVIEWED'=>'Đã kiểm tra','FINALIZED'=>'Đã chốt'])
<div class="page-heading"><div><p class="eyebrow">Admin / Tiền lương</p><h1>Bảng lương</h1><p class="muted">Tạo kỳ → tính theo công/phép → điều chỉnh → kiểm tra → chốt và phát hành.</p></div><form method="GET" class="actions"><label for="month">Kỳ lương</label><input type="month" id="month" name="month" value="{{ $thang }}" required><button>Xem</button></form></div>
<section class="panel"><div class="section-heading"><h2>Kỳ {{ $thang }}</h2><strong>{{ number_format($tongTien,0,',','.') }} ₫ thực nhận</strong></div>
@if(!$ky)<form method="POST" action="{{ route('payroll.periods.store') }}">@csrf<input type="hidden" name="month" value="{{ $thang }}"><p>Chưa tạo kỳ này. Tạo kỳ để lấy thông số công chuẩn từ cấu hình.</p><button>Tạo kỳ {{ $thang }}</button></form>
@else
<p><span class="badge {{ $ky->status==='FINALIZED'?'':'pending' }}">{{ $nhanTrangThai[$ky->status] }}</span> · {{ $ky->standard_days }} ngày chuẩn · {{ $ky->hours_per_day }} giờ/ngày</p>
@if($ky->status!=='FINALIZED')
@if(!$ky->policy_snapshot)<p class="notice">Kỳ này đang dùng quy tắc cũ (ngày chuẩn cố định, chưa trừ nghỉ trưa và chưa có chuyên cần). Áp dụng cấu hình hiện tại để chuyển sang công thức mới.</p>@endif
<form method="POST" action="{{ route('payroll.periods.policy',$ky->id) }}">@csrf<button class="secondary">Áp dụng cấu hình hiện tại &amp; tính lại</button></form>
@if($ky->status==='DRAFT')<p class="notice">Cần tính lại. Các số tiền đang hiển thị có thể là kết quả cũ.</p>@endif
<div class="actions section"><form method="POST" action="{{ route('payroll.periods.calculate',$ky->id) }}">@csrf<button>Tính / tính lại lương</button></form>
@if($ky->status==='CALCULATED')<form method="POST" action="{{ route('payroll.periods.review',$ky->id) }}">@csrf<button class="secondary">Xác nhận đã kiểm tra</button></form>@endif
@if($ky->status==='REVIEWED')<form method="POST" action="{{ route('payroll.periods.finalize',$ky->id) }}">@csrf<button>Chốt & phát hành</button></form>@endif</div>
<p class="hint">Thực nhận = lương theo công + phụ cấp + thưởng chuyên cần + thưởng khác − thuế − bảo hiểm − khấu trừ khác. Quy tắc mới tính theo giờ trong ca, trừ nghỉ trưa; phép năm được hưởng lương. Chuyên cần chỉ xét khi tháng kết thúc. Chỉ chốt sau khi tháng kết thúc. Nếu công/phép hoặc hồ sơ lương thay đổi, cần tính và kiểm tra lại.</p>
@else
<p class="notice">Kỳ đã chốt. Nhân viên xem được phiếu lương đã phát hành; dữ liệu kỳ được khóa.</p>
<a class="button secondary" href="{{ route('payroll.periods.export', $ky->id) }}">Tải CSV đã chốt</a>
<p class="hint">Tải toàn bộ nhân viên trong kỳ, gồm ngày công, thu nhập, từng khoản khấu trừ và thực nhận. Tên và mã nhân viên lấy từ dữ liệu đã lưu của kỳ.</p>
@endif
@endif</section>
<section class="panel section"><div class="table-wrap"><table><thead><tr><th>Nhân viên</th><th>Ngày công</th><th>Thu nhập</th><th>Khấu trừ</th><th>Thực nhận</th><th>Thao tác</th></tr></thead><tbody>@forelse($danhSach as $luong)<tr><td>{{ $luong->employee_name ?? $luong->nhanVien->full_name }}<small class="cell-sub">{{ $luong->employee_code_snapshot ?? $luong->nhanVien->employee_code }}</small></td><td>{{ $luong->paid_days??'Lịch sử' }}</td><td>{{ number_format($luong->gross_salary) }} ₫</td><td>{{ number_format($luong->tax+$luong->insurance+$luong->other_deductions) }} ₫</td><td><strong>{{ number_format($luong->net_salary) }} ₫</strong></td><td><a href="{{ route('payroll.payrolls.show',$luong) }}">Xem / điều chỉnh</a></td></tr>@empty<tr><td colspan="6" class="empty">Chưa có kết quả tính lương trong kỳ.</td></tr>@endforelse</tbody></table></div>@include('partials.phan-trang',['paginator'=>$danhSach])</section>
<section class="panel section"><h2>Các kỳ lương</h2><div class="actions">@forelse($cacKy as $item)<a class="button secondary" href="{{ route('payroll.payrolls',['month'=>sprintf('%04d-%02d',$item->year,$item->month)]) }}">{{ sprintf('%02d/%d',$item->month,$item->year) }} · {{ $nhanTrangThai[$item->status] }}</a>@empty<p>Chưa có kỳ lương.</p>@endforelse</div></section>
@endsection

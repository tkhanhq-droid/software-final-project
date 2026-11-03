@extends('layouts.app')
@section('title','Chi tiết bảng lương')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Admin / Kỳ {{ sprintf('%02d/%d',$luong->period_month,$luong->period_year) }}</p><h1>{{ $luong->employee_name ?? $luong->nhanVien->full_name }}</h1></div><a href="{{ route('payroll.payrolls',['month'=>sprintf('%04d-%02d',$luong->period_year,$luong->period_month)]) }}">← Bảng lương</a></div>
<section class="panel"><dl class="details"><div><dt>Lương cơ bản tại kỳ</dt><dd>{{ $luong->base_salary_snapshot!==null?number_format($luong->base_salary_snapshot).' ₫':'Dữ liệu lịch sử' }}</dd></div><div><dt>Ngày công quy đổi / chuẩn</dt><dd>{{ $luong->paid_days ?? '—' }} / {{ $ky->standard_days ?? '—' }}</dd></div><div><dt>Lương theo công</dt><dd>{{ $luong->earned_salary!==null?number_format($luong->earned_salary).' ₫':'Dữ liệu lịch sử' }}</dd></div><div><dt>Thực nhận</dt><dd>{{ number_format($luong->net_salary) }} ₫</dd></div></dl>
@if($ky?->status==='DRAFT')<p class="notice">Dữ liệu nguồn đã thay đổi hoặc kỳ chưa tính. Cần tính lại trước khi dùng các số tiền dưới đây.</p>@endif
@include('partials.can-cu-luong',['bangLuong'=>$luong])</section>
<form class="panel section" method="POST" action="{{ route('payroll.payrolls.update',$luong) }}">@csrf @method('PUT')
<h2>Các khoản điều chỉnh</h2><p class="hint">Thuế và bảo hiểm nhập theo số tiền minh họa của bài tập. Các khoản này không được tự suy ra theo quy định pháp luật.</p>
<fieldset @disabled($ky?->status==='FINALIZED' || $luong->earned_salary===null)><div class="grid">@foreach(['allowance'=>'Phụ cấp','bonus'=>'Thưởng khác (nhập tay)','tax'=>'Thuế (nhập tay)','insurance'=>'Bảo hiểm (nhập tay)','other_deductions'=>'Khấu trừ khác'] as $key=>$label)<div class="field"><label for="{{ $key }}">{{ $label }} (VND)</label><input type="number" id="{{ $key }}" name="{{ $key }}" min="0" max="99999999999" step="0.01" value="{{ old($key,$luong->$key) }}" required></div>@endforeach</div>
<div class="field"><label for="adjustment_note">Ghi chú điều chỉnh</label><textarea id="adjustment_note" name="adjustment_note" required minlength="3" maxlength="1000">{{ old('adjustment_note',$luong->adjustment_note) }}</textarea></div><button>Lưu và tính lại thực nhận</button></fieldset>
@if($ky?->status==='FINALIZED')<p class="notice">Kỳ đã chốt, các khoản được giữ nguyên.</p>@endif</form>
@endsection

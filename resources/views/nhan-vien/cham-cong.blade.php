@extends('layouts.app')
@section('title', 'Chấm công của tôi')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Thời gian làm việc</p><h1>Chấm công của tôi</h1><p class="muted">Theo dõi giờ vào, giờ ra và thời gian làm việc từng ngày.</p></div><form method="GET" class="actions"><label for="month">Tháng</label><input id="month" type="month" name="month" value="{{ $thang }}" required><button>Xem</button></form></div>
@php($homNay=\App\Models\ChamCong::where('employee_id',auth()->id())->whereDate('work_date',now()->toDateString())->first())
<section class="panel section"><h2>Chấm công hôm nay · {{ now()->format('d/m/Y') }}</h2><div class="actions">
@if(!$homNay)<form method="POST" action="{{ route('portal.attendance.in') }}">@csrf<button>Chấm công vào</button></form>
@elseif(!$homNay->check_out)<p>Đã vào: {{ $homNay->check_in?->format('H:i')??'Thiếu giờ vào' }}</p><form method="POST" action="{{ route('portal.attendance.out') }}">@csrf<button>Chấm công ra</button></form>
@else<p class="notice">Đã hoàn tất: {{ $homNay->check_in?->format('H:i') }} – {{ $homNay->check_out->format('H:i') }} · {{ $homNay->total_hours }} giờ.</p>@endif</div><p class="hint">Thời gian lấy từ máy chủ. Nếu quên chấm ra hôm trước, liên hệ HR để bổ sung.</p></section>
<div class="stats section"><div class="panel stat"><span>Tháng theo dõi</span><strong class="text-metric">{{ \Carbon\Carbon::parse($thang.'-01')->format('m/Y') }}</strong></div><div class="panel stat"><span>Ngày có bản ghi</span><strong>{{ $soNgay }}</strong></div><div class="panel stat"><span>Tổng giờ ghi nhận</span><strong>{{ number_format($tongGio, 1) }} <em>giờ</em></strong></div></div>
<section class="panel section"><h2>Chi tiết bảng công</h2><p class="hint">Giờ ghi nhận là thời gian giữa giờ vào và giờ ra. Khi tính lương theo quy tắc mới, hệ thống chỉ lấy giờ trong ca và loại thời gian nghỉ trưa; xem chi tiết trên phiếu lương. Nếu sai dữ liệu, liên hệ HR để đối chiếu.</p><div class="table-wrap"><table><thead><tr><th>Ngày</th><th>Giờ vào</th><th>Giờ ra</th><th>Tổng giờ</th><th>Trạng thái</th></tr></thead><tbody>
@forelse($danhSach as $cong)<tr><td>{{ $cong->work_date->format('d/m/Y') }}</td><td>{{ $cong->check_in?->format('H:i') ?? '—' }}</td><td>{{ $cong->check_out?->format('H:i') ?? '—' }}</td><td>{{ number_format($cong->total_hours, 2) }}</td><td><span class="badge {{ !$cong->check_out ? 'pending' : '' }}">{{ $cong->check_in && $cong->check_out ? 'Đã ghi nhận' : 'Thiếu giờ' }}</span></td></tr>@empty<tr><td colspan="5" class="empty">Chưa có dữ liệu chấm công trong tháng này.</td></tr>@endforelse
</tbody></table></div>@include('partials.phan-trang', ['paginator' => $danhSach])</section>
@endsection

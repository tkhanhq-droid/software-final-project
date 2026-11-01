@extends('layouts.app')
@section('title','Báo cáo nhân sự')
@section('content')
<div class="page-heading"><div><p class="eyebrow">HR / Báo cáo</p><h1>Công và nghỉ phép</h1><p class="muted">Tổng giờ ghi nhận và số đơn chờ duyệt giao với tháng đã chọn.</p></div></div>
<section class="panel">
    <form class="actions report-filters" method="GET" action="{{ route('hr.reports') }}">
        <div><label for="month">Tháng</label><input id="month" type="month" name="month" value="{{ $month }}" required></div>
        <div><label for="department_id">Phòng ban</label>
            <select id="department_id" name="department_id">
                <option value="">Tất cả phòng ban</option>
                @foreach($phongBan as $pb)
                <option value="{{ $pb->id }}" @selected((string)$filters['department_id'] === (string)$pb->id)>{{ $pb->name }}{{ $pb->status === 'INACTIVE' ? ' (ngừng hoạt động)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="status">Trạng thái nhân viên</label>
            <select id="status" name="status">
                <option value="">Tất cả trạng thái</option>
                <option value="ACTIVE" @selected($filters['status'] === 'ACTIVE')>Đang hoạt động</option>
                <option value="INACTIVE" @selected($filters['status'] === 'INACTIVE')>Ngừng hoạt động</option>
            </select>
        </div>
        <label class="report-checkbox" for="pending_only"><input id="pending_only" type="checkbox" name="pending_only" value="1" @checked($filters['pending_only'])> Chỉ có đơn chờ</label>
        <button>Áp dụng bộ lọc</button>
        <a class="button secondary" href="{{ route('hr.reports', ['month'=>$month]) }}">Xóa bộ lọc</a>
    </form>
    <p class="hint">Bấm áp dụng để cập nhật kết quả. Phòng ban và trạng thái lấy theo hồ sơ hiện tại; giờ công này chưa phải ngày công dùng tính lương.</p>
</section>
<section class="panel section">
    <div class="section-heading"><h2>Kết quả tháng {{ $month }}</h2>
        <div class="actions">
            <a class="button secondary" href="{{ route('hr.reports', array_merge($filters, ['month'=>$month,'download'=>1])) }}">Tải CSV</a>
            <button type="button" data-print>In báo cáo</button>
        </div>
    </div>
    <p><strong>{{ $tongHop['employees'] }}</strong> nhân viên · <strong>{{ number_format($tongHop['hours'], 2, ',', '.') }}</strong> giờ ghi nhận · <strong>{{ $tongHop['pending'] }}</strong> đơn chờ duyệt</p>
    <p class="hint">CSV và số tổng hợp phản ánh bộ lọc đã áp dụng ở trên.</p>
    <div class="table-wrap"><table><thead><tr><th>Mã nhân viên</th><th>Họ tên</th><th>Phòng ban</th><th>Tổng giờ</th><th>Đơn chờ</th></tr></thead>
        <tbody>@forelse($rows as $row)
        <tr>@foreach($row as $v)<td>{{ $v }}</td>@endforeach</tr>
        @empty<tr><td colspan="5" class="empty">Không có nhân viên phù hợp bộ lọc.</td></tr>@endforelse</tbody>
    </table></div>
</section>
@endsection

@extends('layouts.app')
@section('title', $phongBan->name)
@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">Phòng ban · {{ $phongBan->code }}</p><h1>{{ $phongBan->name }}</h1><span class="badge {{ $phongBan->status === 'INACTIVE' ? 'inactive' : '' }}">{{ $phongBan->status === 'ACTIVE' ? 'Hoạt động' : 'Ngừng hoạt động' }}</span></div>
        <div class="actions"><a class="button" href="{{ route('hr.departments.edit', $phongBan) }}">Sửa phòng ban</a><a href="{{ route('hr.departments.index') }}">Về danh sách</a></div>
    </div>
    <section class="panel">
        <h2>Nhân viên trong phòng ban</h2>
        <p class="muted">{{ $danhSachNhanVien->total() }} nhân viên đang được liên kết với phòng ban này.</p>
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Mã nhân viên</th><th scope="col">Họ tên</th><th scope="col">Chức vụ</th><th scope="col">Trạng thái</th></tr></thead>
            <tbody>
                @forelse($danhSachNhanVien as $nhanVien)
                    <tr><td>{{ $nhanVien->employee_code }}</td><td>{{ $nhanVien->full_name }}</td><td>{{ $nhanVien->position ?? 'Chưa cập nhật' }}</td><td>{{ $nhanVien->status === 'ACTIVE' ? 'Đang làm việc' : 'Ngừng hoạt động' }}</td></tr>
                @empty
                    <tr><td colspan="4" class="empty">Chưa có nhân viên trong phòng ban này.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @include('partials.phan-trang', ['paginator' => $danhSachNhanVien])
    </section>
@if($danhSachNhanVien->total()===0)<form class="section" method="POST" action="{{ route('hr.departments.destroy',$phongBan) }}" data-confirm="Xóa phòng ban trống này?">@csrf @method('DELETE')<button class="secondary">Xóa phòng ban trống</button></form>@endif
@endsection

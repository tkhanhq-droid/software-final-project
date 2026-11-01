@extends('layouts.app')
@section('title', 'Phòng ban')
@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">Quản lý nhân sự</p><h1>Phòng ban</h1><p class="muted">{{ $danhSachPhongBan->total() }} phòng ban trong danh sách.</p></div>
        <a class="button" href="{{ route('hr.departments.create') }}">Thêm phòng ban</a>
    </div>
    <div class="panel">
        <form method="GET" action="{{ route('hr.departments.index') }}" class="filters">
            <div><label for="q">Tìm mã hoặc tên</label><input id="q" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Ví dụ: HR hoặc Nhân sự"></div>
            <div><label for="status">Trạng thái</label><select id="status" name="status"><option value="">Tất cả</option><option value="ACTIVE" @selected(request('status') === 'ACTIVE')>Hoạt động</option><option value="INACTIVE" @selected(request('status') === 'INACTIVE')>Ngừng hoạt động</option></select></div>
            <div class="actions"><button type="submit">Lọc</button><a href="{{ route('hr.departments.index') }}">Bỏ lọc</a></div>
        </form>
        @if($errors->any()) <div class="notice error" role="alert">{{ $errors->first() }}</div> @endif
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">Mã</th><th scope="col">Tên phòng ban</th><th scope="col">Nhân viên</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
            <tbody>
                @forelse($danhSachPhongBan as $phongBan)
                    <tr>
                        <td>{{ $phongBan->code }}</td>
                        <td><a href="{{ route('hr.departments.show', $phongBan) }}">{{ $phongBan->name }}</a></td>
                        <td>{{ $phongBan->so_nhan_vien }}</td>
                        <td><span class="badge {{ $phongBan->status === 'INACTIVE' ? 'inactive' : '' }}">{{ $phongBan->status === 'ACTIVE' ? 'Hoạt động' : 'Ngừng hoạt động' }}</span></td>
                        <td><a href="{{ route('hr.departments.edit', $phongBan) }}" aria-label="Sửa phòng ban {{ $phongBan->name }}">Sửa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Không tìm thấy phòng ban. Bạn có thể thêm phòng ban hoặc thay đổi bộ lọc.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @include('partials.phan-trang', ['paginator' => $danhSachPhongBan])
    </div>
@endsection

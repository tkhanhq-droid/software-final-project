<?php

namespace App\Http\Controllers;

use App\Http\Requests\LuuPhongBanRequest;
use App\Models\PhongBan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PhongBanController extends Controller
{
    public function destroy(Request $request, PhongBan $phongBan): RedirectResponse
    {
        Gate::authorize('delete',$phongBan);
        \App\Services\NghiepVu::transaction(function() use($request,$phongBan) {
            $row=PhongBan::whereKey($phongBan->id)->lockForUpdate()->firstOrFail();
            \App\Services\NghiepVu::check(!$row->nhanVien()->exists(),'Không xóa phòng ban đang có nhân viên. Có thể chọn ngừng hoạt động.');
            \App\Services\NghiepVu::log($request->user()->id,'department.delete','department:'.$row->id,$row->only(['code','name']));
            $row->delete();
        });
        return to_route('hr.departments.index')->with('success','Đã xóa phòng ban trống.');
    }
    // GET danh sách: kiểm tra quyền, lọc dữ liệu rồi truyền biến sang Blade.
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PhongBan::class);
        $boLoc = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])],
        ]);

        $danhSachPhongBan = PhongBan::query()
            // Lấy số nhân viên cùng truy vấn, không truy vấn lại cho từng dòng.
            ->withCount('nhanVien as so_nhan_vien')
            ->when($boLoc['q'] ?? null, function ($query, $tuKhoa) {
                $query->where(function ($query) use ($tuKhoa) {
                    $query->where('code', 'like', '%'.$tuKhoa.'%')
                        ->orWhere('name', 'like', '%'.$tuKhoa.'%');
                });
            })
            ->when($boLoc['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        return view('hr.phong-ban.danh-sach', compact('danhSachPhongBan'));
    }

    // GET form thêm; chưa ghi vào database.
    public function create(): View
    {
        Gate::authorize('create', PhongBan::class);

        return view('hr.phong-ban.form', ['phongBan' => new PhongBan(['status' => 'ACTIVE'])]);
    }

    // POST thêm: Request đã kiểm tra quyền và dữ liệu trước khi tới đây.
    public function store(LuuPhongBanRequest $request): RedirectResponse
    {
        try {
            // Chỉ lưu dữ liệu đã validate; không dùng $request->all().
            $phongBan = PhongBan::create($request->validated());
        } catch (UniqueConstraintViolationException $exception) {
            // Hai người có thể gửi cùng mã đồng thời sau bước validation.
            throw ValidationException::withMessages(['code' => 'Mã phòng ban đã tồn tại.']);
        }

        return to_route('hr.departments.show', $phongBan)->with('success', 'Đã tạo phòng ban.');
    }

    // Laravel tìm phòng ban theo ID trên URL; không có bản ghi thì trả 404.
    public function show(PhongBan $phongBan): View
    {
        Gate::authorize('view', $phongBan);
        $danhSachNhanVien = $phongBan->nhanVien()
            ->select('id', 'employee_code', 'full_name', 'position', 'status')
            ->orderBy('employee_code')->paginate(10);

        return view('hr.phong-ban.chi-tiet', compact('phongBan', 'danhSachNhanVien'));
    }

    // GET form sửa: dùng chung view form với thao tác thêm.
    public function edit(PhongBan $phongBan): View
    {
        Gate::authorize('update', $phongBan);

        return view('hr.phong-ban.form', compact('phongBan'));
    }

    // PUT sửa: chỉ cập nhật trường đã được kiểm tra.
    public function update(LuuPhongBanRequest $request, PhongBan $phongBan): RedirectResponse
    {
        try {
            $phongBan->update($request->validated());
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['code' => 'Mã phòng ban đã tồn tại.']);
        }

        // Ngừng hoạt động không xóa phòng ban hay thay đổi hồ sơ nhân viên cũ.
        return to_route('hr.departments.show', $phongBan)->with('success', 'Đã cập nhật phòng ban.');
    }
}

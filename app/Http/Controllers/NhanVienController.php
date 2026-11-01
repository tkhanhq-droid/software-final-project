<?php

namespace App\Http\Controllers;

use App\Http\Requests\LuuNhanVienRequest;
use App\Models\{NhanVien, PhongBan, VaiTro};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class NhanVienController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100'], 'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])]]);
        $danhSach = NhanVien::with('phongBan', 'vaiTro')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('full_name', 'like', '%'.$request->q.'%')->orWhere('employee_code', 'like', '%'.$request->q.'%')))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('employee_code')->paginate(10)->withQueryString();
        $phongBan = PhongBan::orderBy('name')->get();
        return view('hr.nhan-vien.danh-sach', compact('danhSach', 'phongBan'));
    }
    public function create() { return $this->form(new NhanVien(['status' => 'ACTIVE', 'base_salary' => 0])); }
    public function edit(NhanVien $nhanVien) { $this->kiemTraHoSo($nhanVien); return $this->form($nhanVien); }
    private function form(NhanVien $nhanVien)
    {
        $phongBan = PhongBan::where('status', 'ACTIVE')->orWhere('id', $nhanVien->department_id)->orderBy('name')->get();
        return view('hr.nhan-vien.form', compact('nhanVien', 'phongBan'));
    }
    public function show(NhanVien $nhanVien)
    {
        $nhanVien->load('phongBan', 'vaiTro');
        return view('hr.nhan-vien.chi-tiet', compact('nhanVien'));
    }
    public function store(LuuNhanVienRequest $request)
    {
        $duLieu = $request->safe()->except(['password']);
        $duLieu['password_hash'] = Hash::make($request->password);
        // HR cấp tài khoản nhân viên thông thường, không nhận role_id từ form.
        $duLieu['role_id'] = VaiTro::firstOrCreate(['name' => VaiTro::NHAN_VIEN])->id;
        try { $nhanVien = \App\Services\NghiepVu::transaction(function() use($duLieu,$request) {
            $nv=NhanVien::create($duLieu);
            \Illuminate\Support\Facades\DB::table('payroll_periods')->whereIn('status',['CALCULATED','REVIEWED'])->update(['status'=>'DRAFT','reviewed_at'=>null]);
            \App\Services\NghiepVu::log($request->user()->id,'employee.create','employee:'.$nv->id,$nv->only(['employee_code','full_name','role_id','status']));
            return $nv;
        }); }
        catch (UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['email' => 'Mã nhân viên hoặc email đã tồn tại.']); }
        return to_route('hr.employees.show', $nhanVien)->with('success', 'Đã tạo hồ sơ và tài khoản nhân viên.');
    }
    public function update(LuuNhanVienRequest $request, NhanVien $nhanVien)
    {
        $this->kiemTraHoSo($nhanVien);
        $duLieu = $request->safe()->except(['password']);
        if ($request->filled('password')) $duLieu['password_hash'] = Hash::make($request->password);
        try { \App\Services\NghiepVu::transaction(function() use($nhanVien,$duLieu,$request) {
            $nv=NhanVien::whereKey($nhanVien->id)->lockForUpdate()->firstOrFail();
            $this->kiemTraHoSo($nv);
            $before=$nv->only(['full_name','base_salary','hire_date','status','department_id']);
            $nv->fill($duLieu);
            if($nv->isDirty(['status','password_hash'])) $nv->auth_version++;
            if($nv->isDirty(['base_salary','hire_date','status','full_name','employee_code'])) {
                \Illuminate\Support\Facades\DB::table('payroll_periods')->whereIn('status',['CALCULATED','REVIEWED'])->update(['status'=>'DRAFT','reviewed_at'=>null]);
            }
            $nv->save();
            \App\Services\NghiepVu::log($request->user()->id,'employee.update','employee:'.$nv->id,['before'=>$before,'after'=>$nv->only(array_keys($before))]);
        }); }
        catch (UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['email' => 'Mã nhân viên hoặc email đã tồn tại.']); }
        return to_route('hr.employees.show', $nhanVien)->with('success', 'Đã cập nhật hồ sơ. Lịch sử công và lương được giữ nguyên.');
    }
    private function kiemTraHoSo(NhanVien $nhanVien): void
    {
        // Tránh dùng reset mật khẩu HR để chiếm tài khoản quản trị khác.
        abort_unless($nhanVien->coVaiTro(VaiTro::NHAN_VIEN), 403, 'Chỉ được chỉnh sửa tài khoản nhân viên thông thường.');
    }
}

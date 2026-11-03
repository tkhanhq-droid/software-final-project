<?php
namespace App\Http\Controllers;

use App\Models\{NhanVien,VaiTro};
use App\Services\NghiepVu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Validation\Rule;

class HeThongController extends Controller
{
    public function suaTaiKhoan(NhanVien $nhanVien) { return view('admin.sua-tai-khoan',['nv'=>$nhanVien,'vaiTro'=>VaiTro::all()]); }
    public function luuTaiKhoan(Request $r,NhanVien $nhanVien)
    {
        $data=$r->validate(['role_id'=>['required','integer',Rule::exists('roles','id')->whereIn('name',[VaiTro::NHAN_VIEN,VaiTro::HR,VaiTro::PAYROLL])],
            'status'=>['required',Rule::in(['ACTIVE','INACTIVE'])],'password'=>'nullable|string|min:8|max:72|confirmed']);
        NghiepVu::transaction(function() use($r,$nhanVien,$data) {
            $nv=NhanVien::whereKey($nhanVien->id)->lockForUpdate()->firstOrFail();
            $role=VaiTro::findOrFail($data['role_id']);
            NghiepVu::check($nv->id!==$r->user()->id || ($role->name===VaiTro::PAYROLL && $data['status']==='ACTIVE'),'Không tự khóa hoặc gỡ quyền Admin của chính mình.');
            if($nv->status==='ACTIVE' && $nv->coVaiTro(VaiTro::HR,VaiTro::PAYROLL) && ($data['status']!=='ACTIVE' || (int)$data['role_id']!==$nv->role_id)) {
                NghiepVu::check(NhanVien::where('role_id',$nv->role_id)->where('status','ACTIVE')->where('id','!=',$nv->id)->exists(),'Cần giữ ít nhất một tài khoản hoạt động cho vai trò '.$nv->vaiTro->name.'.');
            }
            $before=$nv->only(['role_id','status']); $nv->role_id=$data['role_id']; $nv->status=$data['status'];
            if(!empty($data['password'])) $nv->password_hash=Hash::make($data['password']);
            $nv->auth_version++; $nv->save();
            // Tính lại kỳ nháp nếu danh sách nhân viên thay đổi.
            DB::table('payroll_periods')->whereIn('status',['CALCULATED','REVIEWED'])->update(['status'=>'DRAFT','reviewed_at'=>null]);
            if($nv->id===$r->user()->id) $r->session()->put('auth_version',$nv->auth_version);
            NghiepVu::log($r->user()->id,'account.update','employee:'.$nv->id,['before'=>$before,'after'=>$nv->only(['role_id','status']),'password_reset'=>!empty($data['password'])]);
        });
        return to_route('payroll.accounts')->with('success','Đã cập nhật tài khoản. Quyền mới áp dụng ở lần truy cập tiếp theo.');
    }
    public function cauHinh() { return view('admin.cau-hinh',['settings'=>DB::table('system_settings')->pluck('value','key')]); }
    public function luuCauHinh(Request $r)
    {
        $data=$r->validate(['company_name'=>'required|string|max:100',
            'shift_start'=>'required|date_format:H:i','break_start'=>'required|date_format:H:i|after:shift_start',
            'break_end'=>'required|date_format:H:i|after_or_equal:break_start','shift_end'=>'required|date_format:H:i|after:break_end',
            'attendance_bonus'=>'required|numeric|min:0|max:99999999999|decimal:0,2']);
        $hours=\App\Services\ChinhSachLuong::giayMotNgay($data)/3600;
        NghiepVu::check($hours>=1 && $hours<=8,'Tổng thời gian làm việc thường trong ngày phải từ 1 đến 8 giờ (không gồm nghỉ trưa).');
        $data['hours_per_day']=(string)$hours;
        NghiepVu::transaction(function() use($data,$r) {
            foreach($data as $key=>$value) DB::table('system_settings')->updateOrInsert(['key'=>$key],['value'=>(string)$value]);
            NghiepVu::log($r->user()->id,'settings.update','system',$data);
        });
        return back()->with('success','Đã lưu cấu hình. Thông số công áp dụng cho kỳ lương tạo mới.');
    }
    public function nhatKy(Request $r)
    {
        $r->validate(['q'=>'nullable|string|max:100']);
        $danhSach=DB::table('activity_logs as l')->leftJoin('employees as e','e.id','=','l.actor_id')->select('l.*','e.full_name as actor_name')
            ->when($r->filled('q'),fn($q)=>$q->where('l.action','like','%'.$r->q.'%'))->orderByDesc('l.id')->paginate(20)->withQueryString();
        return view('admin.nhat-ky',compact('danhSach'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\{NhanVien,DonNghiPhep,ChamCong};
use App\Services\{NghiepVu,NghiPhepService,ChamCongService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Auth};

class NghiepVuController extends Controller
{
    public function chamVao(Request $r, ChamCongService $s) { $s->ghiNhan($r->user(),'in'); return back()->with('success','Đã ghi nhận giờ vào.'); }
    public function chamRa(Request $r, ChamCongService $s) { $s->ghiNhan($r->user(),'out'); return back()->with('success','Đã ghi nhận giờ ra và tổng giờ công.'); }
    public function formCong(Request $r) {
        $r->validate(['employee_id'=>'nullable|integer|exists:employees,id','date'=>'nullable|date_format:Y-m-d']);
        $ngay = $r->input('date') ?: now()->toDateString();
        $nhanVienChon = $r->filled('employee_id') ? NhanVien::findOrFail($r->integer('employee_id')) : null;
        $banGhi = $nhanVienChon ? ChamCong::where('employee_id', $nhanVienChon->id)->whereDate('work_date', $ngay)->first() : null;
        // Tải đúng cặp nhân viên/ngày trước khi sửa; tránh mang giờ của người trước sang người mới.
        return view('admin.sua-cong', ['nhanVien'=>NhanVien::orderBy('employee_code')->get(),
            'banGhi'=>$banGhi, 'ngay'=>$ngay, 'nhanVienChon'=>$nhanVienChon]);
    }
    public function luuCong(Request $r, ChamCongService $s)
    {
        $data=$r->validate(['employee_id'=>'required|integer|exists:employees,id','work_date'=>'required|date_format:Y-m-d|before_or_equal:today',
            'check_in'=>'required|date_format:H:i','check_out'=>'required|date_format:H:i','reason'=>'required|string|min:3|max:1000']);
        $s->dieuChinh($r->user(),$data);
        return to_route('hr.attendance',['date'=>$data['work_date']])->with('success','Đã lưu công và thông báo cho nhân viên.');
    }
    public function huyDon(Request $r, DonNghiPhep $don, NghiPhepService $s)
    {
        // URL cá nhân không được dùng để hủy hộ người khác, kể cả HR.
        if($r->routeIs('portal.*')) abort_unless($don->employee_id===$r->user()->id,403);
        $data=$r->validate(['reason'=>'required|string|min:3|max:1000']);
        $s->huy($r->user(),$don,$data['reason']);
        return back()->with('success','Đã hủy đơn và cập nhật số dư phép.');
    }
    public function matKhau(Request $r)
    {
        $data=$r->validate(['current_password'=>'required|string','password'=>'required|string|min:8|max:72|confirmed']);
        NghiepVu::check(Hash::check($data['current_password'],$r->user()->password_hash),'Mật khẩu hiện tại không đúng.');
        NghiepVu::transaction(function() use($r,$data) {
            $nv=NhanVien::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            NghiepVu::check(Hash::check($data['current_password'],$nv->password_hash),'Mật khẩu đã thay đổi, hãy thử lại.');
            $nv->password_hash=Hash::make($data['password']); $nv->auth_version++; $nv->save();
            $r->session()->put('auth_version',$nv->auth_version);
            NghiepVu::log($nv->id,'account.password','employee:'.$nv->id);
        });
        $r->session()->regenerate();
        return back()->with('success','Đã đổi mật khẩu. Các phiên đăng nhập khác sẽ hết hiệu lực.');
    }
    public function thongBao(Request $r)
    {
        return view('nhan-vien.thong-bao',['danhSach'=>DB::table('employee_notifications')->where('employee_id',$r->user()->id)->orderByDesc('id')->paginate(15)]);
    }
    public function docThongBao(Request $r, int $id)
    {
        $item=DB::table('employee_notifications')->where('employee_id',$r->user()->id)->where('id',$id)->firstOrFail();
        DB::table('employee_notifications')->where('id',$id)->whereNull('read_at')->update(['read_at'=>now()]);
        return redirect($item->url);
    }
    public function baoCao(Request $r, \App\Services\BaoCaoNhanSuService $s)
    {
        $data = $r->validate([
            'month'=>'nullable|date_format:Y-m',
            'department_id'=>'nullable|integer|exists:departments,id',
            'status'=>'nullable|in:ACTIVE,INACTIVE',
            'pending_only'=>'nullable|boolean',
        ]);
        $month = $data['month'] ?? now()->format('Y-m');
        $filters = ['department_id'=>$data['department_id'] ?? null,
            'status'=>$data['status'] ?? null, 'pending_only'=>$r->boolean('pending_only')];
        $rows = $s->danhSach($month, $filters);
        if($r->boolean('download')) return response()->streamDownload(function() use($rows) {
            $f=fopen('php://output','w'); fwrite($f,"\xEF\xBB\xBF"); fputcsv($f,['Mã NV','Họ tên','Phòng ban','Tổng giờ ghi nhận','Đơn chờ duyệt']);
            foreach($rows as $row) fputcsv($f,array_map(fn($v)=>preg_match('/^(?:[\t\r\n]|\s*[=+@-])/u',(string)$v)?"'".$v:$v,$row), ',', '"', ''); fclose($f);
        },'bao-cao-hr-'.$month.'.csv',['Content-Type'=>'text/csv; charset=UTF-8', 'Cache-Control'=>'private, no-store']);
        $phongBan = \App\Models\PhongBan::orderBy('name')->get();
        $tongHop = ['employees'=>$rows->count(), 'hours'=>$rows->sum('hours'), 'pending'=>$rows->sum('pending')];
        return view('admin.bao-cao',compact('rows','month','filters','phongBan','tongHop'));
    }
}

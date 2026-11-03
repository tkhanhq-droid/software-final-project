<?php
namespace App\Http\Controllers;

use App\Models\BangLuong;
use App\Services\LuongService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LuongController extends Controller
{
    public function xuat(int $id, \App\Services\XuatBangLuongService $s)
    {
        return $s->taiCsv($id);
    }

    public function index(Request $r)
    {
        $r->validate(['month'=>'nullable|date_format:Y-m']);
        // month= được Laravel chuyển thành null; mặc định của input() chỉ xử lý khóa bị thiếu.
        $thang=$r->input('month') ?: now()->format('Y-m'); [$year,$month]=explode('-',$thang);
        $ky=DB::table('payroll_periods')->where('year',$year)->where('month',$month)->first();
        $query=BangLuong::with('nhanVien')->where('period_year',$year)->where('period_month',$month);
        $tongTien=(clone $query)->sum('net_salary'); $danhSach=$query->orderBy('employee_id')->paginate(15)->withQueryString();
        $cacKy=DB::table('payroll_periods')->orderByDesc('year')->orderByDesc('month')->get();
        return view('admin.bang-luong',compact('thang','ky','danhSach','tongTien','cacKy'));
    }
    public function tao(Request $r, LuongService $s) { $data=$r->validate(['month'=>'required|date_format:Y-m|after_or_equal:2000-01|before_or_equal:2100-12']); $s->taoKy($data['month'],$r->user()->id); return to_route('payroll.payrolls',['month'=>$data['month']])->with('success','Đã tạo kỳ lương.'); }
    public function tinh(Request $r,int $id,LuongService $s) { $s->tinh($id,$r->user()->id); return back()->with('success','Đã tính lương từ dữ liệu công và phép đã duyệt.'); }
    public function chinhSach(Request $r,int $id,LuongService $s) { $s->apDungChinhSach($id,$r->user()->id); return back()->with('success','Đã áp dụng cấu hình hiện tại và tính lại lương. Cần kiểm tra lại trước khi chốt.'); }
    public function duyet(Request $r,int $id,LuongService $s) { $s->duyet($id,$r->user()->id); return back()->with('success','Đã xác nhận kiểm tra kỳ lương.'); }
    public function chot(Request $r,int $id,LuongService $s) { $s->chot($id,$r->user()->id); return back()->with('success','Đã chốt và phát hành phiếu lương cho nhân viên.'); }
    public function chiTiet(BangLuong $bangLuong) { $bangLuong->load('nhanVien'); return view('admin.chi-tiet-luong',['luong'=>$bangLuong,'ky'=>DB::table('payroll_periods')->find($bangLuong->period_id)]); }
    public function sua(Request $r,BangLuong $bangLuong,LuongService $s)
    {
        $rules=['adjustment_note'=>'required|string|min:3|max:1000'];
        foreach(['allowance','bonus','tax','insurance','other_deductions'] as $key) $rules[$key]='required|numeric|min:0|max:99999999999|decimal:0,2';
        $s->sua($bangLuong->id,$r->validate($rules),$r->user()->id); return back()->with('success','Đã lưu các khoản và tính lại thực nhận.');
    }
}

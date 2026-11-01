<?php

namespace App\Http\Controllers;

use App\Models\{BangLuong, ChamCong, DonNghiPhep};
use Illuminate\Http\Request;
use App\Services\NghiPhepService;
use Illuminate\Validation\Rule;

class CongNhanVienController extends Controller
{
    public function chamCong(Request $request)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $thang = $request->input('month') ?: now()->format('Y-m');
        $truyVan = ChamCong::where('employee_id', $request->user()->id)
            ->whereBetween('work_date', [$thang.'-01', \Carbon\Carbon::parse($thang.'-01')->endOfMonth()->toDateString()]);
        $tongGio = (clone $truyVan)->sum('total_hours');
        $soNgay = (clone $truyVan)->count();
        $danhSach = $truyVan->orderByDesc('work_date')->paginate(15)->withQueryString();
        return view('nhan-vien.cham-cong', compact('thang', 'danhSach', 'tongGio', 'soNgay'));
    }

    public function nghiPhep(Request $request)
    {
        $request->validate(['status' => ['nullable', Rule::in(array_keys(DonNghiPhep::TRANG_THAI))], 'year' => ['nullable', 'integer', 'between:2000,2100']]);
        $nam = (int) ($request->input('year') ?: now()->year);
        $soDu = app(NghiPhepService::class)->soDu($request->user()->id, $nam);
        $danhSach = DonNghiPhep::with('nguoiXuLy', 'soNgayTheoNam')->where('employee_id', $request->user()->id)
            ->whereDate('start_date', '<=', $nam.'-12-31')->whereDate('end_date', '>=', $nam.'-01-01')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('id')->paginate(10)->withQueryString();
        return view('nhan-vien.nghi-phep', compact('danhSach', 'nam', 'soDu'));
    }

    public function taoDon(Request $request)
    {
        return view('nhan-vien.tao-don', ['soDu' => app(NghiPhepService::class)->soDu($request->user()->id, now()->year)]);
    }

    public function luuDon(Request $request)
    {
        $duLieu = $request->validate([
            'leave_type' => ['required', Rule::in(array_keys(DonNghiPhep::LOAI))],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'start_date.after_or_equal' => 'Ngày bắt đầu phải từ hôm nay trở đi.',
            'end_date.after_or_equal' => 'Ngày kết thúc không được trước ngày bắt đầu.',
            'reason.required' => 'Vui lòng nhập lý do xin nghỉ.',
            'reason.max' => 'Lý do tối đa 1.000 ký tự.',
        ]);
        app(NghiPhepService::class)->guiDon($request->user(), $duLieu);
        return to_route('portal.leave.index', ['year' => substr($duLieu['start_date'], 0, 4)])->with('success', 'Đã gửi đơn nghỉ phép. Bạn có thể theo dõi trạng thái tại đây.');
    }

    public function phieuLuong(Request $request)
    {
        $request->validate(['year' => ['nullable', 'integer', 'between:2000,2100']]);
        $danhSach = BangLuong::where('employee_id', $request->user()->id)->where('status', 'FINALIZED')
            ->when($request->filled('year'), fn ($q) => $q->where('period_year', $request->year))
            ->orderByDesc('period_year')->orderByDesc('period_month')->paginate(12)->withQueryString();
        return view('nhan-vien.phieu-luong', compact('danhSach'));
    }

    public function chiTietLuong(Request $request, int $bangLuong)
    {
        // Không tin ID trên URL; giới hạn chủ sở hữu ngay trong truy vấn.
        $phieu = BangLuong::with('nhanVien.phongBan')->where('employee_id', $request->user()->id)
            ->where('status', 'FINALIZED')->findOrFail($bangLuong);
        return view('nhan-vien.chi-tiet-luong', compact('phieu'));
    }
}

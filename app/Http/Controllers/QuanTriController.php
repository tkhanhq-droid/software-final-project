<?php

namespace App\Http\Controllers;

use App\Models\{ChamCong, DonNghiPhep};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\NghiPhepService;

class QuanTriController extends Controller
{
    public function taiKhoan(Request $request)
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $danhSach = \App\Models\NhanVien::with('vaiTro', 'phongBan')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('full_name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')))
            ->orderBy('employee_code')->paginate(10)->withQueryString();
        return view('admin.tai-khoan', compact('danhSach'));
    }
    public function phanQuyen() { return view('admin.phan-quyen'); }

    public function chamCong(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $ngay = $request->input('date') ?: now()->toDateString();
        $danhSach = ChamCong::with('nhanVien.phongBan')->whereDate('work_date', $ngay)->orderBy('employee_id')->paginate(15)->withQueryString();
        return view('admin.cham-cong', compact('ngay', 'danhSach'));
    }
    public function nghiPhep(Request $request)
    {
        $request->validate(['status' => ['nullable', Rule::in(array_keys(DonNghiPhep::TRANG_THAI))]]);
        $danhSach = DonNghiPhep::with('nhanVien', 'nguoiXuLy', 'soNgayTheoNam')->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('id')->paginate(10)->withQueryString();
        return view('admin.nghi-phep', compact('danhSach'));
    }
    public function chiTietDon(DonNghiPhep $don, NghiPhepService $service)
    {
        $don->load('nhanVien.phongBan', 'nguoiXuLy', 'soNgayTheoNam');
        $cacNam = range($don->start_date->year, $don->end_date->year);
        $soDuTheoNam = collect($cacNam)->map(fn ($nam) => $service->soDu($don->employee_id, $nam));
        return view('admin.chi-tiet-don', compact('don', 'soDuTheoNam'));
    }
    public function xuLyDon(Request $request, DonNghiPhep $don, NghiPhepService $service)
    {
        $duLieu = $request->validate([
            'decision' => ['required', Rule::in(['APPROVED', 'REJECTED'])],
            'review_note' => ['nullable', 'required_if:decision,REJECTED', 'string', 'max:1000'],
        ], ['review_note.required_if' => 'Vui lòng nhập lý do từ chối.', 'review_note.max' => 'Ghi chú tối đa 1.000 ký tự.',
            'decision.required' => 'Vui lòng chọn duyệt hoặc từ chối.', 'decision.in' => 'Quyết định không hợp lệ.']);
        $service->xuLy($request->user(), $don, $duLieu['decision'], $duLieu['review_note'] ?? null);
        return to_route('hr.leave.show', $don)->with('success', $duLieu['decision'] === 'APPROVED'
            ? 'Đã duyệt đơn. Kết quả và số dư phép của nhân viên đã được cập nhật.'
            : 'Đã từ chối đơn. Nhân viên có thể xem lý do; số dư phép không bị trừ.');
    }
}

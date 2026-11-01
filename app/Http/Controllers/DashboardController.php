<?php

namespace App\Http\Controllers;

use App\Models\PhongBan;
use App\Models\NhanVien;
use App\Models\VaiTro;
use App\Models\ChamCong;
use App\Models\DonNghiPhep;
use App\Models\BangLuong;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function dieuHuong(Request $request): RedirectResponse
    {
        $tenRoute = match ($request->user()->vaiTro?->name) {
            VaiTro::NHAN_VIEN => 'employee.dashboard',
            VaiTro::HR => 'hr.dashboard',
            VaiTro::PAYROLL => 'payroll.dashboard',
            default => abort(403),
        };

        return to_route($tenRoute);
    }

    public function nhanVien(): View
    {
        return view('dashboard', ['khuVuc' => 'employee'] + $this->thongKeCaNhan());
    }

    public function hr(): View
    {
        return view('dashboard', [
            'khuVuc' => 'hr',
            'tongPhongBan' => PhongBan::count(),
            'tongNhanVien' => NhanVien::count(),
            'nhanVienMoi' => NhanVien::with('phongBan')->latest('id')->limit(5)->get(),
            'donChoDuyet' => DonNghiPhep::where('status', 'PENDING')->count(),
        ] + $this->thongKeCaNhan());
    }

    public function payroll(): View
    {
        return view('dashboard', ['khuVuc' => 'payroll', 'soBangLuong' => BangLuong::count(),
            'soBanNhap' => BangLuong::where('status', 'DRAFT')->count()] + $this->thongKeCaNhan());
    }

    private function thongKeCaNhan(): array
    {
        $id = auth()->id();
        return [
            'gioThangNay' => ChamCong::where('employee_id', $id)->whereBetween('work_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('total_hours'),
            'donCuaToi' => DonNghiPhep::where('employee_id', $id)->where('status', 'PENDING')->count(),
            'phieuMoi' => BangLuong::where('employee_id', $id)->where('status', 'FINALIZED')->orderByDesc('period_year')->orderByDesc('period_month')->first(),
            'donGanDay' => DonNghiPhep::where('employee_id', $id)->latest('id')->limit(3)->get(),
        ];
    }

    public function hoSo(Request $request): View
    {
        // Không nhận employee_id từ URL: mọi vai trò chỉ xem hồ sơ của chính mình.
        $nhanVien = $request->user()->load('vaiTro', 'phongBan');

        return view('ho-so', compact('nhanVien'));
    }
}

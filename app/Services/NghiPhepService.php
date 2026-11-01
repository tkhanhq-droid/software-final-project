<?php

namespace App\Services;

use App\Models\{DonNghiPhep, NhanVien, VaiTro};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NghiPhepService
{
    public function ngayTheoNam(string $tuNgay, string $denNgay): array
    {
        $batDau = CarbonImmutable::parse($tuNgay)->startOfDay();
        $ketThuc = CarbonImmutable::parse($denNgay)->startOfDay();
        $cacNam = [];
        for ($ngay = $batDau; $ngay->lte($ketThuc); $ngay = $ngay->addDay()) {
            if ($ngay->isWeekday()) $cacNam[$ngay->year] = ($cacNam[$ngay->year] ?? 0) + 1;
        }
        return $cacNam;
    }

    public function luuSoNgay(DonNghiPhep $don): array
    {
        $cacNam = $this->ngayTheoNam($don->start_date->toDateString(), $don->end_date->toDateString());
        foreach ($cacNam as $nam => $soNgay) {
            DB::table('pto_request_days')->insertOrIgnore(['request_id' => $don->id, 'year' => $nam, 'days' => $soNgay]);
            if ($don->leave_type === 'ANNUAL') $this->capPhep($don->employee_id, $nam);
        }
        return $cacNam;
    }

    public function capPhep(int $nhanVienId, int $nam): void
    {
        DB::table('leave_balances')->insertOrIgnore(['employee_id' => $nhanVienId, 'year' => $nam,
            'entitled_days' => config('nghi-phep.ngay_phep_nam'), 'created_at' => now()]);
    }

    public function soDu(int $nhanVienId, int $nam): array
    {
        $duocCap = (int) (DB::table('leave_balances')->where('employee_id', $nhanVienId)->where('year', $nam)
            ->value('entitled_days') ?? config('nghi-phep.ngay_phep_nam'));
        $query = DB::table('pto_request_days as days')->join('pto_requests as requests', 'requests.id', '=', 'days.request_id')
            ->where('requests.employee_id', $nhanVienId)->where('requests.leave_type', 'ANNUAL')->where('days.year', $nam);
        $daDung = (int) (clone $query)->where('requests.status', 'APPROVED')->sum('days.days');
        $dangCho = (int) (clone $query)->where('requests.status', 'PENDING')->sum('days.days');
        return ['nam' => $nam, 'duocCap' => $duocCap, 'daDung' => $daDung, 'dangCho' => $dangCho, 'conLai' => $duocCap - $daDung];
    }

    public function guiDon(NhanVien $nhanVien, array $duLieu): DonNghiPhep
    {
        $batDau = CarbonImmutable::parse($duLieu['start_date']);
        $ketThuc = CarbonImmutable::parse($duLieu['end_date']);
        if ($batDau->diffInDays($ketThuc) + 1 > config('nghi-phep.toi_da_ngay_mot_don')) {
            throw ValidationException::withMessages(['end_date' => 'Mỗi đơn tối đa 366 ngày theo lịch.']);
        }
        if (! $this->ngayTheoNam($duLieu['start_date'], $duLieu['end_date'])) {
            throw ValidationException::withMessages(['end_date' => 'Khoảng nghỉ phải có ít nhất một ngày làm việc từ thứ Hai đến thứ Sáu.']);
        }
        return NghiepVu::transaction(function () use ($nhanVien, $duLieu) {
            NghiepVu::unlocked($duLieu['start_date'], $duLieu['end_date']);
            $nhanVien = NhanVien::whereKey($nhanVien->id)->lockForUpdate()->firstOrFail();
            $this->kiemTraNgayVaoLam($nhanVien, $duLieu['start_date'], 'start_date');
            $trung = DonNghiPhep::where('employee_id', $nhanVien->id)->whereIn('status', ['PENDING', 'APPROVED'])
                ->whereDate('start_date', '<=', $duLieu['end_date'])->whereDate('end_date', '>=', $duLieu['start_date'])->exists();
            if ($trung) throw ValidationException::withMessages(['start_date' => 'Khoảng ngày trùng với đơn đang chờ hoặc đã được duyệt.']);
            $don = DonNghiPhep::create($duLieu + ['employee_id' => $nhanVien->id, 'status' => 'PENDING']);
            $this->luuSoNgay($don);
            NghiepVu::log($nhanVien->id, 'leave.submit', 'leave:'.$don->id);
            // Cho gửi đơn chờ vượt số dư; HR chỉ có thể duyệt khi còn đủ phép.
            return $don;
        }, 3);
    }

    public function xuLy(NhanVien $hr, DonNghiPhep $don, string $quyetDinh, ?string $ghiChu): void
    {
        abort_unless($hr->status === 'ACTIVE' && $hr->coVaiTro(VaiTro::HR), 403);
        abort_if($hr->id === $don->employee_id, 403, 'Không được tự duyệt hoặc từ chối đơn của mình.');
        if (! in_array($quyetDinh, ['APPROVED', 'REJECTED'], true)) {
            throw ValidationException::withMessages(['decision' => 'Quyết định không hợp lệ.']);
        }
        $ghiChu = trim($ghiChu ?? '');
        if (($quyetDinh === 'REJECTED' && $ghiChu === '') || mb_strlen($ghiChu) > 1000) {
            throw ValidationException::withMessages(['review_note' => 'Từ chối cần có lý do; ghi chú tối đa 1.000 ký tự.']);
        }
        NghiepVu::transaction(function () use ($hr, $don, $quyetDinh, $ghiChu) {
            // Cùng khóa nhân viên trước ở cả gửi và duyệt để chống trừ vượt số dư.
            $nhanVien = NhanVien::whereKey($don->employee_id)->lockForUpdate()->firstOrFail();
            $don = DonNghiPhep::whereKey($don->id)->lockForUpdate()->firstOrFail();
            NghiepVu::unlocked($don->start_date->toDateString(), $don->end_date->toDateString());
            if ($don->status !== 'PENDING') {
                throw ValidationException::withMessages(['decision' => 'Đơn đã được xử lý. Không thể duyệt/từ chối lần nữa.']);
            }
            $this->luuSoNgay($don);
            $phanBo = $don->soNgayTheoNam()->pluck('days', 'year');
            if ($quyetDinh === 'APPROVED') {
                // Hồ sơ có thể đổi sau khi gửi đơn. Kiểm tra lại trong transaction,
                // trước khi duyệt/trừ phép; vẫn cho HR từ chối đơn không hợp lệ.
                $this->kiemTraNgayVaoLam($nhanVien, $don->start_date->toDateString(), 'decision');
                if ($phanBo->sum() === 0) throw ValidationException::withMessages(['decision' => 'Đơn không có ngày làm việc. Hãy từ chối và yêu cầu gửi lại.']);
                $trungDonDaDuyet = DonNghiPhep::where('employee_id', $don->employee_id)->where('id', '!=', $don->id)
                    ->where('status', 'APPROVED')->whereDate('start_date', '<=', $don->end_date->toDateString())
                    ->whereDate('end_date', '>=', $don->start_date->toDateString())->exists();
                if ($trungDonDaDuyet) throw ValidationException::withMessages(['decision' => 'Khoảng nghỉ trùng với một đơn đã duyệt. Hãy kiểm tra lại trước khi xử lý.']);
                if ($don->leave_type === 'ANNUAL') {
                    foreach ($phanBo as $nam => $soNgay) {
                        $soDu = $this->soDu($don->employee_id, $nam);
                        if ($soNgay > $soDu['conLai']) {
                            throw ValidationException::withMessages(['decision' => "Không đủ phép năm {$nam}: còn {$soDu['conLai']} ngày, đơn cần {$soNgay} ngày."]);
                        }
                    }
                }
            }
            $don->forceFill(['status' => $quyetDinh, 'approved_by' => $hr->id, 'approved_at' => now(),
                'review_note' => $ghiChu ?: null])->save();
            NghiepVu::invalidate($don->start_date->toDateString(), $don->end_date->toDateString());
            NghiepVu::log($hr->id, 'leave.review', 'leave:'.$don->id, ['decision'=>$quyetDinh,'note'=>$ghiChu]);
            NghiepVu::notify($don->employee_id, 'Đơn nghỉ #'.$don->id.': '.DonNghiPhep::TRANG_THAI[$quyetDinh], '/my/leave?year='.$don->start_date->year);
            // Số đã dùng được tổng hợp từ đơn APPROVED: trạng thái và số dư đổi cùng transaction.
        }, 3);
    }

    private function kiemTraNgayVaoLam(NhanVien $nhanVien, string $batDau, string $truongLoi): void
    {
        if ($nhanVien->hire_date && $batDau < $nhanVien->hire_date->toDateString()) {
            throw ValidationException::withMessages([
                $truongLoi => 'Ngày nghỉ không được trước ngày vào làm '.$nhanVien->hire_date->format('d/m/Y').'.',
            ]);
        }
    }

    public function huy(NhanVien $actor, DonNghiPhep $don, string $reason): void
    {
        NghiepVu::transaction(function() use($actor,$don,$reason) {
            $don=DonNghiPhep::whereKey($don->id)->lockForUpdate()->firstOrFail();
            $owner=$actor->id===$don->employee_id;
            abort_unless($owner || $actor->coVaiTro(VaiTro::HR),403);
            NghiepVu::check(in_array($don->status,['PENDING','APPROVED'],true),'Chỉ hủy được đơn chờ duyệt hoặc đã duyệt.');
            if($don->status==='APPROVED') {
                abort_unless($actor->coVaiTro(VaiTro::HR) && !$owner,403,'HR khác phải hủy đơn đã duyệt để hoàn phép.');
            }
            NghiepVu::unlocked($don->start_date->toDateString(),$don->end_date->toDateString());
            $before=$don->status;
            $don->forceFill(['status'=>'CANCELLED','cancelled_by'=>$actor->id,'cancelled_at'=>now(),'cancel_reason'=>$reason])->save();
            NghiepVu::invalidate($don->start_date->toDateString(),$don->end_date->toDateString());
            NghiepVu::log($actor->id,'leave.cancel','leave:'.$don->id,['before'=>$before,'reason'=>$reason]);
            NghiepVu::notify($don->employee_id,'Đơn nghỉ #'.$don->id.' đã hủy. Phép năm đã duyệt được hoàn lại.','/my/leave?year='.$don->start_date->year);
        });
    }
}

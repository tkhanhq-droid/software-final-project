<?php

namespace App\Services;

use App\Models\{NhanVien, ChamCong, DonNghiPhep};
use Carbon\CarbonImmutable;

class ChinhSachLuong
{
    public static function hienTai(): array
    {
        $policy = ['version'=>2];
        foreach (['shift_start', 'break_start', 'break_end', 'shift_end', 'attendance_bonus'] as $key) {
            $policy[$key] = NghiepVu::setting($key);
        }
        return $policy;
    }

    public static function giayMotNgay(array $p): int
    {
        $seconds = fn ($time) => ((int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2)) * 60;
        return $seconds($p['break_start']) - $seconds($p['shift_start'])
            + $seconds($p['shift_end']) - $seconds($p['break_end']);
    }

    public static function ngayTrongThang(int $year, int $month): array
    {
        $start = CarbonImmutable::create($year, $month, 1)->startOfDay();
        $days = [];
        for ($d=$start; $d->month === $start->month; $d=$d->addDay()) {
            if ($d->isWeekday()) $days[] = $d->toDateString();
        }
        return $days;
    }

    public function tinh(NhanVien $nv, object $period): array
    {
        $p = json_decode($period->policy_snapshot, true, flags: JSON_THROW_ON_ERROR);
        $days = self::ngayTrongThang($period->year, $period->month);
        $start = CarbonImmutable::parse($days[0])->startOfMonth();
        $end = $start->endOfMonth();
        $now = CarbonImmutable::now();
        // Chỉ kết luận thiếu công sau khi ca của ngày đó kết thúc.
        $cutoff = $now->format('H:i') >= $p['shift_end'] ? $now->startOfDay() : $now->subDay()->startOfDay();
        $cutoff = $cutoff->min($end->startOfDay());
        $daily = self::giayMotNgay($p);
        NghiepVu::check($daily > 0, 'Ca làm việc không hợp lệ.');
        $cards = ChamCong::where('employee_id', $nv->id)
            ->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $cutoff->toDateString())->get()->keyBy(fn ($c) => $c->work_date->toDateString());
        $leaves = DonNghiPhep::where('employee_id', $nv->id)->where('status', 'APPROVED')
            ->whereDate('start_date', '<=', $cutoff->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())->get();
        $leaveByDay = [];
        foreach ($leaves as $leave) {
            for ($d=CarbonImmutable::parse($leave->start_date)->max($start); $d->lte(CarbonImmutable::parse($leave->end_date)->min($cutoff)); $d=$d->addDay()) {
                $date = $d->toDateString();
                NghiepVu::check(!isset($leaveByDay[$date]), 'Nhân viên '.$nv->employee_code.' có phép đã duyệt trùng ngày '.$date.'.');
                $leaveByDay[$date] = $leave->leave_type;
            }
        }
        $summary = ['scheduled_days'=>0, 'worked_hours'=>0, 'annual_leave_days'=>0, 'unpaid_leave_days'=>0,
            'sick_leave_days'=>0, 'unapproved_absence_days'=>0, 'short_hours'=>0];
        $rows = []; $hours = []; $annual = []; $paidSeconds = 0; $workedSeconds = 0; $shortSeconds = 0;
        foreach ($days as $date) {
            if ($date > $cutoff->toDateString() || ($nv->hire_date && $date < $nv->hire_date->toDateString())) continue;
            $summary['scheduled_days']++;
            $card = $cards->get($date);
            $leave = $leaveByDay[$date] ?? null;
            $worked = 0;
            if ($card) {
                NghiepVu::check((bool) ($card->check_in && $card->check_out), 'Nhân viên '.$nv->employee_code.' còn thiếu giờ vào/ra ngày '.$date.'. HR cần bổ sung trước.');
                NghiepVu::check($card->check_out->gt($card->check_in) && $card->check_in->toDateString()===$date
                    && $card->check_out->toDateString()===$date && $card->check_out->lte($now),
                    'Giờ chấm công không hợp lệ của '.$nv->employee_code.' ngày '.$date.'.');
                foreach ([['shift_start','break_start'], ['break_end','shift_end']] as [$from,$to]) {
                    $a = max($card->check_in->timestamp, CarbonImmutable::parse($date.' '.$p[$from])->timestamp);
                    $b = min($card->check_out->timestamp, CarbonImmutable::parse($date.' '.$p[$to])->timestamp);
                    $worked += max(0, $b-$a);
                }
            }
            // Phép năm trả đủ ngày, không cộng hai lần nếu có cả bản ghi công.
            if ($leave === 'ANNUAL') {
                $credited = $daily; $source = 'Phép năm đã duyệt';
                $summary['annual_leave_days']++; $annual[] = $date;
            } elseif (in_array($leave, ['UNPAID', 'SICK'], true)) {
                NghiepVu::check($worked === 0, 'Nhân viên '.$nv->employee_code.' có công trùng ngày nghỉ '.$date.'. HR cần đối chiếu công hoặc hủy đơn trước khi tính.');
                $credited = 0;
                $source = $leave === 'UNPAID' ? 'Nghỉ không lương đã duyệt' : 'Nghỉ ốm đã duyệt (không trả lương công ty)';
                $summary[$leave === 'UNPAID' ? 'unpaid_leave_days' : 'sick_leave_days']++;
            } else {
                $credited = $worked;
                if ($worked === 0) {
                    $source = 'Vắng chưa có phép được duyệt'; $summary['unapproved_absence_days']++;
                } elseif ($worked < $daily) {
                    $source = 'Đi làm thiếu giờ'; $shortSeconds += $daily-$worked;
                } else $source = 'Đi làm đủ giờ';
            }
            $paidSeconds += $credited; $workedSeconds += $worked;
            $hours[$date] = round($credited/3600, 4);
            $rows[$date] = ['worked_hours'=>round($worked/3600, 4), 'paid_hours'=>$hours[$date], 'source'=>$source];
        }
        $summary['worked_hours'] = round($workedSeconds/3600, 4);
        $summary['short_hours'] = round($shortSeconds/3600, 4);
        $summary['unpaid_hours'] = round(($summary['scheduled_days']*$daily-$paidSeconds)/3600, 4);
        $monthComplete = $now->gt($end);
        $fullEmployment = !$nv->hire_date || $nv->hire_date->toDateString() <= $days[0];
        $fullCredit = $paidSeconds === count($days)*$daily;
        $eligible = $monthComplete && $fullEmployment && $fullCredit;
        $reason = !$monthComplete ? 'Tạm tính: chỉ xét thưởng sau khi tháng kết thúc.'
            : (!$fullEmployment ? 'Chưa làm đủ kỳ do vào làm giữa tháng.'
            : (!$fullCredit ? 'Không đủ công hưởng lương trong tháng; xem các ngày thiếu công bên dưới.'
            : 'Đủ công hưởng lương cả tháng; phép năm đã duyệt được bảo toàn chuyên cần.'));
        // Tính bằng giây trước khi làm tròn tiền; không dùng ngày công đã làm tròn 2 số.
        $earned = bcadd(bcdiv(bcmul((string) $nv->base_salary, (string) $paidSeconds, 4),
            (string) (count($days)*$daily), 4), '0.5', 0);
        return ['paid_days'=>round($paidSeconds/$daily, 2), 'earned_salary'=>$earned,
            'attendance_bonus'=>$eligible ? $p['attendance_bonus'] : 0,
            'calculation_detail'=>json_encode(['version'=>2, 'policy'=>$p, 'standard_days'=>count($days),
                'hours_per_day'=>$daily/3600, 'calculated_through'=>$cutoff->toDateString(), 'is_provisional'=>!$monthComplete,
                'summary'=>$summary, 'days'=>$rows, 'hours_by_day'=>$hours, 'annual_leave_days'=>$annual,
                'bonus_eligible'=>$eligible, 'bonus_reason'=>$reason], JSON_UNESCAPED_UNICODE)];
    }
}

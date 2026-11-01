<?php

namespace App\Services;

use App\Models\{ChamCong,NhanVien,VaiTro};
use Carbon\CarbonImmutable;

class ChamCongService
{
    public function ghiNhan(NhanVien $nv, string $action): void
    {
        NghiepVu::transaction(function() use($nv,$action) {
            $now=CarbonImmutable::now(); $date=$now->toDateString();
            NghiepVu::unlocked($date);
            NghiepVu::check(!$nv->hire_date || $nv->hire_date->toDateString()<=$date,'Chưa đến ngày vào làm.');
            $row=ChamCong::where('employee_id',$nv->id)->whereDate('work_date',$date)->lockForUpdate()->first();
            if($action==='in') {
                NghiepVu::check(!$row,'Hôm nay đã có bản ghi chấm công. Liên hệ HR nếu cần điều chỉnh.');
                $row=ChamCong::create(['employee_id'=>$nv->id,'work_date'=>$date,'check_in'=>$now,'total_hours'=>0]);
            } else {
                NghiepVu::check($row && $row->check_in && !$row->check_out,'Cần chấm công vào trước và chỉ được chấm ra một lần.');
                NghiepVu::check($now->gt($row->check_in),'Giờ ra phải sau giờ vào.');
                $row->update(['check_out'=>$now,'total_hours'=>round($row->check_in->diffInSeconds($now)/3600,2)]);
            }
            NghiepVu::invalidate($date);
            NghiepVu::log($nv->id,'attendance.'.$action,'timecard:'.$row->id);
        });
    }
    public function dieuChinh(NhanVien $hr, array $data): void
    {
        abort_unless($hr->coVaiTro(VaiTro::HR),403);
        NghiepVu::transaction(function() use($hr,$data) {
            NghiepVu::unlocked($data['work_date']);
            $nv=NhanVien::findOrFail($data['employee_id']);
            NghiepVu::check(!$nv->hire_date || $nv->hire_date->toDateString()<=$data['work_date'],'Ngày công trước ngày vào làm.');
            $in=CarbonImmutable::parse($data['work_date'].' '.$data['check_in']);
            $out=CarbonImmutable::parse($data['work_date'].' '.$data['check_out']);
            NghiepVu::check($out->gt($in) && $out->lte(now()),'Giờ ra phải sau giờ vào và không ở tương lai.');
            $row=ChamCong::where('employee_id',$nv->id)->whereDate('work_date',$data['work_date'])->first()
                ?? new ChamCong(['employee_id'=>$nv->id,'work_date'=>$data['work_date']]);
            $before=$row->exists?$row->toArray():null;
            $row->fill(['check_in'=>$in,'check_out'=>$out,'total_hours'=>round($in->diffInSeconds($out)/3600,2),
                'correction_note'=>$data['reason'],'corrected_by'=>$hr->id,'corrected_at'=>now()])->save();
            NghiepVu::invalidate($data['work_date']);
            NghiepVu::log($hr->id,'attendance.correct','timecard:'.$row->id,['before'=>$before,'after'=>$row->toArray()]);
            NghiepVu::notify($nv->id,'HR đã cập nhật công ngày '.$data['work_date'],'/my/attendance?month='.substr($data['work_date'],0,7));
        });
    }
}

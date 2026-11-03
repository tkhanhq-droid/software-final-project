<?php

namespace App\Services;

use App\Models\{NhanVien,BangLuong,ChamCong,DonNghiPhep};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class LuongService
{
    public function taoKy(string $month, int $actor): int
    {
        return NghiepVu::transaction(function() use($month,$actor) {
            [$year,$m]=explode('-',$month);
            NghiepVu::check(!DB::table('payroll_periods')->where('year',$year)->where('month',$m)->exists(),'Kỳ này đã tồn tại.');
            $id=DB::table('payroll_periods')->insertGetId(['year'=>$year,'month'=>$m,
                ...$this->thongSo((int)$year,(int)$m),'status'=>'DRAFT']);
            NghiepVu::log($actor,'payroll.create','period:'.$id);
            return $id;
        });
    }
    private function ky(int $id): object { return DB::table('payroll_periods')->where('id',$id)->lockForUpdate()->firstOrFail(); }
    private function kiemTraDonCho(object $p): void
    {
        if(!$p->policy_snapshot) return;
        $start=CarbonImmutable::create($p->year,$p->month,1)->startOfDay();
        $pending=DonNghiPhep::whereIn('employee_id',BangLuong::where('period_id',$p->id)->select('employee_id'))
            ->where('status','PENDING')->whereDate('start_date','<=',$start->endOfMonth()->toDateString())
            ->whereDate('end_date','>=',$start->toDateString())->exists();
        NghiepVu::check(!$pending,'Còn đơn nghỉ phép chờ duyệt trong kỳ. HR cần xử lý rồi tính lại trước khi kiểm tra lương.');
    }
    private function thongSo(int $year, int $month): array
    {
        $policy=ChinhSachLuong::hienTai();
        return ['standard_days'=>count(ChinhSachLuong::ngayTrongThang($year,$month)),
            'hours_per_day'=>ChinhSachLuong::giayMotNgay($policy)/3600,
            'policy_snapshot'=>json_encode($policy,JSON_UNESCAPED_UNICODE)];
    }
    public function apDungChinhSach(int $id, int $actor): void
    {
        NghiepVu::transaction(function() use($id,$actor) {
            $p=$this->ky($id);
            NghiepVu::check($p->status!=='FINALIZED','Không đổi chính sách của kỳ đã chốt.');
            DB::table('payroll_periods')->where('id',$id)->update($this->thongSo($p->year,$p->month)+['status'=>'DRAFT','reviewed_at'=>null]);
            // Áp dụng và tính lại cùng giao dịch; nếu công/phép lỗi thì khôi phục cả chính sách cũ.
            $this->tinh($id,$actor);
            NghiepVu::log($actor,'payroll.policy','period:'.$id,['previous'=>$p->policy_snapshot,'current'=>ChinhSachLuong::hienTai()]);
        });
    }
    public function tinh(int $id, int $actor): void
    {
        NghiepVu::transaction(function() use($id,$actor) {
            $p=$this->ky($id); NghiepVu::check($p->status!=='FINALIZED','Kỳ đã chốt không được tính lại.');
            $start=CarbonImmutable::create($p->year,$p->month,1)->startOfDay(); $end=$start->endOfMonth();
            NghiepVu::check($start->lte(now()),'Không tính lương cho tháng chưa bắt đầu.');
            $existing=BangLuong::where('period_id',$id)->pluck('employee_id');
            $employees=NhanVien::where(fn($q)=>$q->where('status','ACTIVE')->orWhereIn('id',$existing))
                ->where(fn($q)=>$q->whereNull('hire_date')->orWhere('hire_date','<=',$end->toDateString()))->orderBy('id')->lockForUpdate()->get();
            NghiepVu::check($employees->isNotEmpty(),'Không có nhân viên để tính lương.');
            foreach($employees as $nv) {
                if($p->policy_snapshot) {
                    $row=BangLuong::firstOrNew(['employee_id'=>$nv->id,'period_month'=>$p->month,'period_year'=>$p->year]);
                    NghiepVu::check(!$row->exists || $row->status!=='FINALIZED','Không ghi đè phiếu lương đã phát hành.');
                    $row->fill(app(ChinhSachLuong::class)->tinh($nv,$p)+['period_id'=>$id,'employee_name'=>$nv->full_name,
                        'employee_code_snapshot'=>$nv->employee_code,'base_salary_snapshot'=>$nv->base_salary,'status'=>'DRAFT']);
                    foreach(['allowance','bonus','tax','insurance','other_deductions'] as $key) if($row->$key===null) $row->$key=0;
                    $this->totals($row); $row->save();
                    continue;
                }
                $cards=ChamCong::where('employee_id',$nv->id)->whereDate('work_date','>=',$start->toDateString())->whereDate('work_date','<=',$end->toDateString())->get();
                NghiepVu::check(!$cards->contains(fn($c)=>!$c->check_in || !$c->check_out),'Nhân viên '.$nv->employee_code.' còn thiếu giờ vào/ra. HR cần bổ sung trước.');
                $hours=[];
                foreach($cards as $c) {
                    $day=$c->work_date->toDateString();
                    if($c->work_date->isWeekday() && (!$nv->hire_date || $day >= $nv->hire_date->toDateString())) $hours[$day]=min((float)$p->hours_per_day,(float)$c->total_hours);
                }
                $leaveDays=[];
                $leaves=DonNghiPhep::where('employee_id',$nv->id)->where('status','APPROVED')->where('leave_type','ANNUAL')
                    ->whereDate('start_date','<=',$end->toDateString())->whereDate('end_date','>=',$start->toDateString())->get();
                foreach($leaves as $leave) {
                    $from=CarbonImmutable::parse($leave->start_date)->max($start);
                    $to=CarbonImmutable::parse($leave->end_date)->min($end)->min(CarbonImmutable::now()->startOfDay());
                    for($day=$from;$day->lte($to);$day=$day->addDay()) {
                        if($day->isWeekday() && (!$nv->hire_date || $day->toDateString()>=$nv->hire_date->toDateString())) {
                            $hours[$day->toDateString()]=(float)$p->hours_per_day; $leaveDays[$day->toDateString()]=true;
                        }
                    }
                }
                // Tối đa một ngày công/ngày; phép năm và công cùng ngày không tính hai lần.
                $paid=min((float)$p->standard_days, round(array_sum($hours)/(float)$p->hours_per_day,2));
                $row=BangLuong::firstOrNew(['employee_id'=>$nv->id,'period_month'=>$p->month,'period_year'=>$p->year]);
                NghiepVu::check(!$row->exists || $row->status!=='FINALIZED','Đã có phiếu lương phát hành trong kỳ; không ghi đè dữ liệu lịch sử.');
                $earned=bcadd(bcdiv(bcmul((string)$nv->base_salary,(string)$paid,4),(string)$p->standard_days,4),'0.5',0);
                $row->fill(['period_id'=>$id,'employee_name'=>$nv->full_name,'employee_code_snapshot'=>$nv->employee_code,
                    'base_salary_snapshot'=>$nv->base_salary,'paid_days'=>$paid,'earned_salary'=>$earned,'status'=>'DRAFT',
                    'calculation_detail'=>json_encode(['hours_by_day'=>$hours,'annual_leave_days'=>array_keys($leaveDays),'standard_days'=>$p->standard_days,'hours_per_day'=>$p->hours_per_day],JSON_UNESCAPED_UNICODE)]);
                foreach(['allowance','bonus','tax','insurance','other_deductions'] as $key) if($row->$key===null) $row->$key=0;
                $this->totals($row); $row->save();
            }
            DB::table('payroll_periods')->where('id',$id)->update(['status'=>'CALCULATED','calculated_at'=>now(),'reviewed_at'=>null]);
            NghiepVu::log($actor,'payroll.calculate','period:'.$id,['employees'=>$employees->count()]);
        });
    }
    private function totals(BangLuong $row): void
    {
        $gross=bcadd(bcadd((string)$row->earned_salary,(string)$row->allowance,2),(string)$row->bonus,2);
        $gross=bcadd($gross,(string)($row->attendance_bonus??0),2);
        $deduction=bcadd(bcadd((string)$row->tax,(string)$row->insurance,2),(string)$row->other_deductions,2);
        NghiepVu::check(bccomp($gross,$deduction,2)>=0,'Khấu trừ vượt thu nhập của nhân viên '.$row->employee_id.'. Điều chỉnh khoản trừ trước khi tính lại.');
        $row->gross_salary=$gross; $row->net_salary=bcsub($gross,$deduction,2);
    }
    public function sua(int $id, array $data, int $actor): void
    {
        NghiepVu::transaction(function() use($id,$data,$actor) {
            $row=BangLuong::findOrFail($id);
            NghiepVu::check($row->period_id!==null,'Phiếu lịch sử chưa gắn kỳ, không sửa trực tiếp.');
            $p=$this->ky($row->period_id);
            NghiepVu::check($p->status!=='FINALIZED' && $row->status!=='FINALIZED','Không sửa được lương đã chốt.');
            NghiepVu::check($row->earned_salary!==null,'Cần tính kỳ lương trước khi nhập các khoản điều chỉnh.');
            $before=$row->only(['allowance','bonus','tax','insurance','other_deductions']);
            $row->fill($data); $this->totals($row); $row->save();
            DB::table('payroll_periods')->where('id',$p->id)->update(['status'=>$p->status==='DRAFT'?'DRAFT':'CALCULATED','reviewed_at'=>null]);
            NghiepVu::log($actor,'payroll.adjust','payroll:'.$id,['before'=>$before,'after'=>$data]);
        });
    }
    public function duyet(int $id, int $actor): void
    {
        NghiepVu::transaction(function() use($id,$actor) {
            $p=$this->ky($id);
            NghiepVu::check($p->status==='CALCULATED','Cần tính lại dữ liệu mới nhất trước khi kiểm tra.');
            NghiepVu::check(BangLuong::where('period_id',$id)->exists(),'Kỳ chưa có bảng lương.');
            $this->kiemTraDonCho($p);
            DB::table('payroll_periods')->where('id',$id)->update(['status'=>'REVIEWED','reviewed_at'=>now()]);
            NghiepVu::log($actor,'payroll.review','period:'.$id);
        });
    }
    public function chot(int $id, int $actor): void
    {
        NghiepVu::transaction(function() use($id,$actor) {
            $p=$this->ky($id);
            NghiepVu::check($p->status==='REVIEWED','Kỳ phải được kiểm tra trước khi chốt; không chốt lại.');
            $this->kiemTraDonCho($p);
            NghiepVu::check(CarbonImmutable::create($p->year,$p->month,1)->endOfMonth()->lt(now()),'Chỉ chốt sau khi tháng kết thúc.');
            NghiepVu::check($p->calculated_at && CarbonImmutable::parse($p->calculated_at)->gt(CarbonImmutable::create($p->year,$p->month,1)->endOfMonth()),'Cần tính lại sau khi tháng kết thúc để bao gồm toàn bộ ngày phép trong tháng.');
            // Nguồn công/phép đổi sẽ đưa kỳ về DRAFT trong cùng khóa nghiệp vụ.
            $rows=BangLuong::where('period_id',$id)->get();
            NghiepVu::check($rows->isNotEmpty(),'Kỳ chưa có dữ liệu.');
            BangLuong::where('period_id',$id)->update(['status'=>'FINALIZED']);
            DB::table('payroll_periods')->where('id',$id)->update(['status'=>'FINALIZED','finalized_at'=>now(),'finalized_by'=>$actor]);
            foreach($rows as $r) NghiepVu::notify($r->employee_id,sprintf('Đã phát hành phiếu lương %02d/%d.',$p->month,$p->year),'/my/payslips/'.$r->id);
            NghiepVu::log($actor,'payroll.finalize','period:'.$id,['count'=>$rows->count(),'net_total'=>$rows->sum('net_salary')]);
        });
    }
}

<?php

namespace Tests\Feature;

use App\Models\{BangLuong, ChamCong, DonNghiPhep, NhanVien, VaiTro};
use App\Services\{ChinhSachLuong, LuongService, NghiPhepService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoNhanVienMau;
use Tests\TestCase;

class ChinhSachLuongTest extends TestCase
{
    use RefreshDatabase, TaoNhanVienMau;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-07-02 18:00:00'));
    }

    private function cong(NhanVien $nv, string $date, string $in='08:00', string $out='17:00'): void
    {
        ChamCong::create(['employee_id'=>$nv->id, 'work_date'=>$date, 'check_in'=>$date.' '.$in,
            'check_out'=>$date.' '.$out, 'total_hours'=>99]); // Không tin tổng giờ lưu cũ.
    }

    private function phep(NhanVien $nv, string $type, string $status='APPROVED', string $date='2026-06-01'): DonNghiPhep
    {
        return DonNghiPhep::create(['employee_id'=>$nv->id, 'leave_type'=>$type, 'status'=>$status,
            'start_date'=>$date, 'end_date'=>$date, 'reason'=>'Kiểm thử công và phép']);
    }

    public function test_du_cong_phep_nam_khong_luong_om_vang_va_thieu_gio(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL);
        $cases=[
            'full'=>[22000000,500000], 'annual'=>[22000000,500000], 'unpaid'=>[21000000,0],
            'sick'=>[21000000,0], 'absent'=>[21000000,0], 'pending'=>[21000000,0],
            'rejected'=>[21000000,0], 'cancelled'=>[21000000,0], 'half'=>[21500000,0],
            'late'=>[21937500,0], 'minute'=>[21997917,0], 'overtime'=>[22000000,500000],
        ];
        $employees=[];
        foreach($cases as $case=>$expected) {
            $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>22000000]); $employees[$case]=$nv;
            foreach(ChinhSachLuong::ngayTrongThang(2026,6) as $date) {
                if($date==='2026-06-01') {
                    if(in_array($case,['annual','unpaid','sick','absent','pending','rejected','cancelled'])) continue;
                    $this->cong($nv,$date,match($case){'late'=>'08:30','minute'=>'08:01',default=>'08:00'},
                        match($case){'half'=>'12:00','overtime'=>'20:00',default=>'17:00'});
                } else $this->cong($nv,$date);
            }
            if(in_array($case,['annual','unpaid','sick'])) $this->phep($nv,match($case){'annual'=>'ANNUAL','unpaid'=>'UNPAID','sick'=>'SICK'});
            if(in_array($case,['pending','rejected','cancelled'])) $this->phep($nv,'ANNUAL',strtoupper($case));
        }
        $s=app(LuongService::class); $id=$s->taoKy('2026-06',$admin->id); $s->tinh($id,$admin->id);
        $this->assertDatabaseHas('payroll_periods',['id'=>$id,'standard_days'=>22,'hours_per_day'=>8]);
        foreach($cases as $case=>[$earned,$bonus]) {
            $row=BangLuong::where('employee_id',$employees[$case]->id)->firstOrFail();
            $this->assertEquals($earned,$row->earned_salary,$case);
            $this->assertEquals($bonus,$row->attendance_bonus,$case);
            $this->assertEquals($earned+$bonus,$row->net_salary,$case);
        }
        $row=BangLuong::where('employee_id',$employees['annual']->id)->first();
        $this->assertSame(1,json_decode($row->calculation_detail,true)['summary']['annual_leave_days']);
        // Công trùng phép năm không tăng thành hai ngày hoặc thêm tiền.
        $this->cong($employees['annual'],'2026-06-01'); $s->tinh($id,$admin->id);
        $this->assertEquals(22500000,$row->fresh()->net_salary);
        $this->actingAs($admin)->get('/payroll/payrolls/'.$row->id)->assertOk()->assertSee('Thưởng chuyên cần tự động')->assertSee('Ngày phép năm hưởng lương');
        DonNghiPhep::where('status','PENDING')->update(['status'=>'REJECTED']);
        $s->tinh($id,$admin->id);
        $s->duyet($id,$admin->id); $s->chot($id,$admin->id);
        $csv=$this->get("/payroll/periods/$id/export")->assertOk()->streamedContent();
        $this->assertStringContainsString('Thưởng chuyên cần',$csv);
        $this->assertStringContainsString('22500000',$csv);
        $this->actingAs($employees['annual'])->get('/my/payslips/'.$row->id)->assertOk()->assertSee('500.000')->assertSee('Căn cứ tính lương');
    }

    public function test_giua_thang_khong_tinh_ngay_tuong_lai_va_chua_tra_chuyen_can(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL); $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>22000000]);
        $this->cong($nv,'2026-06-01'); $this->cong($nv,'2026-06-02');
        $this->phep($nv,'ANNUAL','APPROVED','2026-06-03');
        $this->travelTo(\Carbon\Carbon::parse('2026-06-02 10:00:00'));
        $s=app(LuongService::class); $id=$s->taoKy('2026-06',$admin->id); $s->tinh($id,$admin->id);
        $r=BangLuong::where('employee_id',$nv->id)->first();
        $this->assertEquals(1000000,$r->earned_salary); $this->assertEquals(0,$r->attendance_bonus);
        $d=json_decode($r->calculation_detail,true);
        $this->assertSame('2026-06-01',$d['calculated_through']);
        $this->assertSame(0,$d['summary']['unapproved_absence_days']);
        $this->assertCount(1,$d['days']);
        $this->travelTo(\Carbon\Carbon::parse('2026-06-03 18:00:00')); $s->tinh($id,$admin->id);
        $this->assertEquals(3000000,$r->fresh()->earned_salary);
        $this->assertEquals(0,$r->fresh()->attendance_bonus);
    }

    public function test_vao_lam_giua_thang_khong_tinh_vang_truoc_ngay_vao_va_khong_thuong_ca_thang(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL);
        $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>22000000,'hire_date'=>'2026-06-16']);
        foreach(ChinhSachLuong::ngayTrongThang(2026,6) as $day) $this->cong($nv,$day);
        $s=app(LuongService::class); $id=$s->taoKy('2026-06',$admin->id); $s->tinh($id,$admin->id);
        $r=BangLuong::where('employee_id',$nv->id)->first();
        $this->assertEquals(11000000,$r->earned_salary); $this->assertEquals(0,$r->attendance_bonus);
        $this->assertSame(0,json_decode($r->calculation_detail,true)['summary']['unapproved_absence_days']);
    }

    public function test_cong_trung_nghi_khong_luong_bi_chan_va_giao_dich_khong_do_dang(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL); $nv=$this->taoNhanVien();
        $this->cong($nv,'2026-06-01'); $this->phep($nv,'UNPAID');
        $id=app(LuongService::class)->taoKy('2026-06',$admin->id);
        $this->actingAs($admin)->post("/payroll/periods/$id/calculate")->assertSessionHasErrors('operation');
        $this->assertDatabaseCount('payrolls',0);
    }

    public function test_cau_hinh_snapshot_tach_thuong_khac_va_giu_ky_da_chot(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL); $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>22000000]);
        foreach(ChinhSachLuong::ngayTrongThang(2026,6) as $day) $this->cong($nv,$day);
        $s=app(LuongService::class); $id=$s->taoKy('2026-06',$admin->id); $s->tinh($id,$admin->id);
        $r=BangLuong::where('employee_id',$nv->id)->first();
        $this->actingAs($admin)->put('/payroll/payrolls/'.$r->id,['allowance'=>100000,'bonus'=>200000,'tax'=>100000,'insurance'=>100000,'other_deductions'=>0,'adjustment_note'=>'Bổ sung thưởng khác','attendance_bonus'=>9999999])->assertSessionHasNoErrors();
        $this->assertEquals(22600000,$r->fresh()->net_salary); $this->assertEquals(500000,$r->fresh()->attendance_bonus);
        $data=['company_name'=>'Test','shift_start'=>'08:00','break_start'=>'12:00','break_end'=>'13:00','shift_end'=>'17:00','attendance_bonus'=>700000];
        $this->put('/payroll/settings',$data)->assertSessionHasNoErrors();
        $s->tinh($id,$admin->id); $this->assertEquals(500000,$r->fresh()->attendance_bonus);
        $this->post("/payroll/periods/$id/policy")->assertSessionHasNoErrors();
        $this->assertEquals(700000,$r->fresh()->attendance_bonus);
        $this->assertEquals(200000,$r->fresh()->bonus);
        $s->duyet($id,$admin->id); $s->chot($id,$admin->id);
        $before=$r->fresh()->toArray();
        $this->post("/payroll/periods/$id/policy")->assertSessionHasErrors('operation');
        $this->assertSame($before,$r->fresh()->toArray());
        $this->actingAs($nv)->post("/payroll/periods/$id/policy")->assertForbidden();
    }

    public function test_nang_cap_ky_cu_giu_khoan_nhap_tay_va_thay_mau_so(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL); $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>12000000]);
        $this->cong($nv,'2026-06-01');
        ChamCong::where('employee_id',$nv->id)->update(['total_hours'=>8]);
        $id=DB::table('payroll_periods')->insertGetId(['year'=>2026,'month'=>6,'standard_days'=>26,'hours_per_day'=>8,'status'=>'DRAFT']);
        $s=app(LuongService::class); $s->tinh($id,$admin->id);
        $r=BangLuong::where('employee_id',$nv->id)->first(); $this->assertEquals(461538,$r->earned_salary);
        $s->sua($r->id,['allowance'=>100000,'bonus'=>200000,'tax'=>0,'insurance'=>0,'other_deductions'=>0],$admin->id);
        $this->actingAs($admin)->post("/payroll/periods/$id/policy")->assertSessionHasNoErrors();
        $this->assertEquals(545455,$r->fresh()->earned_salary);
        $this->assertEquals(845455,$r->fresh()->net_salary);
        $this->assertDatabaseHas('activity_logs',['action'=>'payroll.policy','subject'=>'period:'.$id]);
    }

    public function test_chan_cau_hinh_sai_thu_tu_va_tong_gio(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL); $this->actingAs($admin);
        $data=['company_name'=>'Test','shift_start'=>'08:00','break_start'=>'12:00','break_end'=>'13:00','shift_end'=>'17:00','attendance_bonus'=>0];
        $this->put('/payroll/settings',array_replace($data,['break_end'=>'11:00']))->assertSessionHasErrors('break_end');
        $this->put('/payroll/settings',array_replace($data,['shift_end'=>'18:00']))->assertSessionHasErrors('operation');
        $this->put('/payroll/settings',array_replace($data,['attendance_bonus'=>-1]))->assertSessionHasErrors('attendance_bonus');
        $this->put('/payroll/settings',$data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('system_settings',['key'=>'attendance_bonus','value'=>'0']);
    }

    public function test_don_cho_duyet_chan_kiem_tra_va_hr_duyet_buoc_tinh_lai(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL); $hr=$this->taoNhanVien(VaiTro::HR);
        $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>22000000]);
        $don=$this->phep($nv,'ANNUAL','PENDING');
        $s=app(LuongService::class); $id=$s->taoKy('2026-06',$admin->id); $s->tinh($id,$admin->id);
        $this->actingAs($admin)->post("/payroll/periods/$id/review")->assertSessionHasErrors('operation');
        app(NghiPhepService::class)->xuLy($hr,$don,'APPROVED','Đồng ý');
        $this->assertDatabaseHas('payroll_periods',['id'=>$id,'status'=>'DRAFT']);
        $this->post("/payroll/periods/$id/review")->assertSessionHasErrors('operation');
        $s->tinh($id,$admin->id);
        $this->assertEquals(1000000,BangLuong::where('employee_id',$nv->id)->value('earned_salary'));
        $this->post("/payroll/periods/$id/review")->assertSessionHasNoErrors();
    }

    public function test_loi_nang_cap_khoi_phuc_chinh_sach_va_so_tien_cu(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL); $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>12000000]);
        $this->cong($nv,'2026-06-01'); ChamCong::where('employee_id',$nv->id)->update(['total_hours'=>8]);
        $id=DB::table('payroll_periods')->insertGetId(['year'=>2026,'month'=>6,'standard_days'=>26,'hours_per_day'=>8,'status'=>'DRAFT']);
        $s=app(LuongService::class); $s->tinh($id,$admin->id);
        $before=BangLuong::where('period_id',$id)->get()->toArray();
        $this->phep($nv,'UNPAID');
        $this->actingAs($admin)->post("/payroll/periods/$id/policy")->assertSessionHasErrors('operation');
        $this->assertDatabaseHas('payroll_periods',['id'=>$id,'standard_days'=>26,'policy_snapshot'=>null,'status'=>'CALCULATED']);
        $this->assertSame($before,BangLuong::where('period_id',$id)->get()->toArray());
    }
}

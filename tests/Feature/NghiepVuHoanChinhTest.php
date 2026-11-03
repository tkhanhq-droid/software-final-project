<?php

namespace Tests\Feature;

use App\Models\{NhanVien,VaiTro,PhongBan,ChamCong,DonNghiPhep,BangLuong};
use App\Services\{NghiPhepService,LuongService,NghiepVu};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Hash};
use Tests\Support\TaoNhanVienMau;
use Tests\TestCase;

class NghiepVuHoanChinhTest extends TestCase
{
    use RefreshDatabase,TaoNhanVienMau;
    protected function setUp(): void { parent::setUp(); $this->travelTo(\Carbon\Carbon::parse('2026-11-02 18:00:00')); }
    private function cong(NhanVien $nv,string $day='2026-10-01',int $hours=8): void
    {
        ChamCong::create(['employee_id'=>$nv->id,'work_date'=>$day,'check_in'=>$day.' 08:00:00','check_out'=>$day.' '.sprintf('%02d:00:00',8+$hours+($hours>4?1:0)),'total_hours'=>$hours]);
    }
    private function don(NhanVien $nv,string $day='2026-10-02'): DonNghiPhep
    {
        return app(NghiPhepService::class)->guiDon($nv,['start_date'=>$day,'end_date'=>$day,'leave_type'=>'ANNUAL','reason'=>'Nghỉ việc gia đình']);
    }
    public function test_cham_cong_dung_chu_so_huu_va_khong_lap(): void
    {
        $nv=$this->taoNhanVien(); $khac=$this->taoNhanVien();
        $this->travelTo(now()->setTime(8,0));
        $this->actingAs($nv)->post('/my/attendance/in',['employee_id'=>$khac->id,'check_in'=>'2000-01-01'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('timecards',['employee_id'=>$nv->id,'check_in'=>'2026-11-02 08:00:00']);
        $this->post('/my/attendance/in')->assertSessionHasErrors('operation');
        $this->travelTo(now()->setTime(16,0));
        $this->withSession(['last_activity_at'=>now()->timestamp]);
        $this->post('/my/attendance/out')->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(8,ChamCong::first()->total_hours);
        $this->post('/my/attendance/out')->assertSessionHasErrors('operation');
        $this->assertDatabaseCount('timecards',1);
        $this->actingAs($khac)->post('/my/attendance/out')->assertSessionHasErrors('operation');
    }
    public function test_hr_dieu_chinh_cong_co_ly_do_va_chan_du_lieu_sai(): void
    {
        $nv=$this->taoNhanVien(); $hr=$this->taoNhanVien(VaiTro::HR);
        $data=['employee_id'=>$nv->id,'work_date'=>'2026-10-01','check_in'=>'08:00','check_out'=>'16:00','reason'=>'Bổ sung quên chấm công'];
        $this->actingAs($nv)->post('/hr/attendance',$data)->assertForbidden();
        $this->actingAs($hr)->post('/hr/attendance',$data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('timecards',['employee_id'=>$nv->id,'total_hours'=>8,'corrected_by'=>$hr->id]);
        $this->assertDatabaseHas('activity_logs',['action'=>'attendance.correct','actor_id'=>$hr->id]);
        $this->assertDatabaseHas('employee_notifications',['employee_id'=>$nv->id]);
        $this->post('/hr/attendance',array_replace($data,['check_out'=>'07:00']))->assertSessionHasErrors('operation');
        $this->post('/hr/attendance',array_replace($data,['reason'=>'']))->assertSessionHasErrors('reason');
        $this->post('/hr/attendance',array_replace($data,['work_date'=>'2026-12-01']))->assertSessionHasErrors('work_date');
        $this->assertDatabaseCount('timecards',1);
    }
    public function test_huy_don_va_hoan_phep_chi_mot_lan(): void
    {
        $nv=$this->taoNhanVien(); $hr=$this->taoNhanVien(VaiTro::HR); $other=$this->taoNhanVien();
        $don=$this->don($nv); $s=app(NghiPhepService::class);
        $s->xuLy($hr,$don,'APPROVED','Đồng ý');
        $this->assertSame(11,$s->soDu($nv->id,2026)['conLai']);
        $this->actingAs($nv)->post('/my/leave/'.$don->id.'/cancel',['reason'=>'Xin hủy'])->assertForbidden();
        $this->actingAs($other)->post('/my/leave/'.$don->id.'/cancel',['reason'=>'Xin hủy'])->assertForbidden();
        $this->actingAs($hr)->post('/hr/leave/'.$don->id.'/cancel',['reason'=>'Nhân viên đi làm lại'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('CANCELLED',$don->fresh()->status);
        $this->assertSame(12,$s->soDu($nv->id,2026)['conLai']);
        $this->post('/hr/leave/'.$don->id.'/cancel',['reason'=>'Hủy lần nữa'])->assertSessionHasErrors('operation');
        $this->assertSame(12,$s->soDu($nv->id,2026)['conLai']);
        $pending=$this->don($nv,'2026-10-05');
        $this->actingAs($nv)->post('/my/leave/'.$pending->id.'/cancel',['reason'=>'Không nghỉ nữa'])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/my/leave?year=2026&status=CANCELLED')->assertOk()->assertSee('Đã hủy');
    }
    public function test_luong_lien_thong_cong_phep_dieu_chinh_chot_phieu_va_khoa(): void
    {
        $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>22000000]);
        $hr=$this->taoNhanVien(VaiTro::HR); $admin=$this->taoNhanVien(VaiTro::PAYROLL);
        $this->cong($nv); $this->cong($nv,'2026-10-02',4);
        $don=$this->don($nv); app(NghiPhepService::class)->xuLy($hr,$don,'APPROVED','Đồng ý');
        $this->actingAs($admin)->post('/payroll/periods',['month'=>'2026-10'])->assertRedirect()->assertSessionHasNoErrors();
        $id=DB::table('payroll_periods')->value('id');
        $this->post("/payroll/periods/$id/calculate")->assertRedirect()->assertSessionHasNoErrors();
        $luong=BangLuong::where('employee_id',$nv->id)->firstOrFail();
        $this->assertEquals(2,$luong->paid_days); // 8h công + phép trùng 4h chỉ tính một ngày.
        $this->assertEquals(2000000,$luong->earned_salary);
        $this->actingAs($nv)->get('/my/payslips/'.$luong->id)->assertNotFound();
        $this->actingAs($admin)->put('/payroll/payrolls/'.$luong->id,['allowance'=>100000,'bonus'=>200000,'tax'=>50000,'insurance'=>100000,'other_deductions'=>50000,'adjustment_note'=>'Khoản điều chỉnh tháng 10','net_salary'=>999])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(2100000,$luong->fresh()->net_salary);
        $this->post("/payroll/periods/$id/finalize")->assertSessionHasErrors('operation');
        $this->post("/payroll/periods/$id/review")->assertRedirect()->assertSessionHasNoErrors();
        $this->post("/payroll/periods/$id/finalize")->assertRedirect()->assertSessionHasNoErrors();
        $this->post("/payroll/periods/$id/finalize")->assertSessionHasErrors('operation');
        $this->post("/payroll/periods/$id/calculate")->assertSessionHasErrors('operation');
        $this->assertDatabaseHas('employee_notifications',['employee_id'=>$nv->id,'url'=>'/my/payslips/'.$luong->id]);
        $nv->update(['full_name'=>'Tên mới','base_salary'=>50000000]);
        $this->actingAs($nv)->get('/my/payslips/'.$luong->id)->assertOk()->assertSee('2.100.000')->assertSee('Nhân viên thử 1');
        $this->actingAs($hr)->post('/hr/leave/'.$don->id.'/cancel',['reason'=>'Hủy sau chốt'])->assertSessionHasErrors('operation');
        $this->post('/hr/attendance',['employee_id'=>$nv->id,'work_date'=>'2026-10-01','check_in'=>'08:00','check_out'=>'12:00','reason'=>'Chỉnh sau chốt'])->assertSessionHasErrors('operation');
        $this->assertSame('APPROVED',$don->fresh()->status);
        $this->assertEquals(2100000,$luong->fresh()->net_salary);
    }
    public function test_sua_nguon_buoc_tinh_lai_khong_chot_so_lieu_cu(): void
    {
        $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>22000000]); $hr=$this->taoNhanVien(VaiTro::HR); $admin=$this->taoNhanVien(VaiTro::PAYROLL);
        $this->cong($nv); $s=app(LuongService::class); $id=$s->taoKy('2026-10',$admin->id); $s->tinh($id,$admin->id); $s->duyet($id,$admin->id);
        $this->actingAs($hr)->post('/hr/attendance',['employee_id'=>$nv->id,'work_date'=>'2026-10-01','check_in'=>'08:00','check_out'=>'12:00','reason'=>'Chỉnh đúng giờ thực tế'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payroll_periods',['id'=>$id,'status'=>'DRAFT']);
        $this->actingAs($admin)->post("/payroll/periods/$id/finalize")->assertSessionHasErrors('operation');
        $this->post("/payroll/periods/$id/review")->assertSessionHasErrors('operation');
        $this->post("/payroll/periods/$id/calculate")->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(500000,BangLuong::where('employee_id',$nv->id)->value('earned_salary'));
    }
    public function test_thieu_gio_khau_tru_am_va_ky_chua_ket_thuc_bi_chan(): void
    {
        $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>21000000]); $admin=$this->taoNhanVien(VaiTro::PAYROLL);
        $id=app(LuongService::class)->taoKy('2026-11',$admin->id);
        $c=ChamCong::create(['employee_id'=>$nv->id,'work_date'=>'2026-11-02','check_in'=>'2026-11-02 08:00:00']);
        $this->actingAs($admin)->post("/payroll/periods/$id/calculate")->assertSessionHasErrors('operation');
        $this->assertDatabaseCount('payrolls',0);
        $c->update(['check_out'=>'2026-11-02 17:00:00','total_hours'=>8]);
        $this->post("/payroll/periods/$id/calculate")->assertRedirect()->assertSessionHasNoErrors();
        $row=BangLuong::where('employee_id',$nv->id)->firstOrFail();
        $data=['allowance'=>0,'bonus'=>0,'tax'=>0,'insurance'=>0,'other_deductions'=>2000000,'adjustment_note'=>'Trừ quá nhiều'];
        $this->put('/payroll/payrolls/'.$row->id,$data)->assertSessionHasErrors('operation');
        $this->assertEquals(1000000,$row->fresh()->net_salary);
        $this->put('/payroll/payrolls/'.$row->id,array_replace($data,['bonus'=>-1]))->assertSessionHasErrors('bonus');
        $this->post("/payroll/periods/$id/review")->assertRedirect()->assertSessionHasNoErrors();
        $this->post("/payroll/periods/$id/finalize")->assertSessionHasErrors('operation');
    }
    public function test_cau_hinh_chi_ap_dung_ky_moi_va_phan_quyen_post(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL); $nv=$this->taoNhanVien();
        $id=app(LuongService::class)->taoKy('2026-10',$admin->id);
        $this->actingAs($nv)->put('/payroll/settings',['company_name'=>'Test','shift_start'=>'08:00','break_start'=>'12:00','break_end'=>'13:00','shift_end'=>'16:00','attendance_bonus'=>700000])->assertForbidden();
        foreach(["/payroll/periods/$id/calculate","/payroll/periods/$id/review","/payroll/periods/$id/finalize"] as $url) $this->post($url)->assertForbidden();
        $this->actingAs($admin)->put('/payroll/settings',['company_name'=>'Test','shift_start'=>'08:00','break_start'=>'12:00','break_end'=>'13:00','shift_end'=>'16:00','attendance_bonus'=>700000])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/payroll/periods',['month'=>'2026-11'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payroll_periods',['month'=>10,'standard_days'=>22,'hours_per_day'=>8]);
        $this->assertDatabaseHas('payroll_periods',['month'=>11,'standard_days'=>21,'hours_per_day'=>7]);
        $this->post('/payroll/periods',['month'=>'2026-11'])->assertSessionHasErrors('operation');
        $this->put('/payroll/settings',['company_name'=>'Test','shift_start'=>'bad','attendance_bonus'=>-1])->assertSessionHasErrors(['shift_start','attendance_bonus']);
    }
    public function test_tai_khoan_mat_khau_va_bao_ve_admin_hr_cuoi(): void
    {
        $admin=$this->taoNhanVien(VaiTro::PAYROLL); $hr=$this->taoNhanVien(VaiTro::HR); $nv=$this->taoNhanVien();
        $this->actingAs($admin)->put('/payroll/accounts/'.$admin->id,['role_id'=>$nv->role_id,'status'=>'ACTIVE'])->assertSessionHasErrors('operation');
        $this->put('/payroll/accounts/'.$hr->id,['role_id'=>$nv->role_id,'status'=>'ACTIVE'])->assertSessionHasErrors('operation');
        $this->put('/payroll/accounts/'.$nv->id,['role_id'=>$hr->role_id,'status'=>'ACTIVE','password'=>'NewPassword@123','password_confirmation'=>'NewPassword@123'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewPassword@123',$nv->fresh()->password_hash));
        $this->assertTrue($nv->fresh()->coVaiTro(VaiTro::HR));
        $this->assertStringNotContainsString('NewPassword@123',DB::table('activity_logs')->pluck('detail')->implode(''));
        $this->actingAs($hr)->put('/payroll/accounts/'.$nv->id,['role_id'=>$admin->role_id,'status'=>'ACTIVE'])->assertForbidden();
        $this->actingAs($nv->fresh())->put('/profile/password',['current_password'=>'Wrong','password'=>'Changed@123','password_confirmation'=>'Changed@123'])->assertSessionHasErrors('operation');
        $this->put('/profile/password',['current_password'=>'NewPassword@123','password'=>'Changed@123','password_confirmation'=>'Changed@123'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Changed@123',$nv->fresh()->password_hash));
    }
    public function test_phien_cu_het_hieu_luc_sau_reset_mat_khau(): void
    {
        $nv=$this->taoNhanVien();
        $this->post('/login',['email'=>$nv->email,'password'=>'Password@123'])->assertRedirect();
        DB::table('employees')->where('id',$nv->id)->increment('auth_version');
        $this->app['auth']->forgetGuards();
        $this->get('/profile')->assertRedirect('/login');
    }
    public function test_thong_bao_chi_chu_so_huu_doc_duoc(): void
    {
        $nv=$this->taoNhanVien(); $other=$this->taoNhanVien();
        NghiepVu::notify($nv->id,'Thông báo riêng','/my/leave'); $id=DB::table('employee_notifications')->value('id');
        $this->actingAs($other)->get('/my/notifications')->assertOk()->assertDontSee('Thông báo riêng');
        $this->post('/my/notifications/'.$id.'/read')->assertNotFound();
        $this->assertDatabaseHas('employee_notifications',['id'=>$id,'read_at'=>null]);
        $this->actingAs($nv)->post('/my/notifications/'.$id.'/read')->assertRedirect('/my/leave');
        $this->assertNotNull(DB::table('employee_notifications')->value('read_at'));
    }
    public function test_xoa_phong_ban_trong_va_chan_phong_co_nhan_vien(): void
    {
        $hr=$this->taoNhanVien(VaiTro::HR); $nv=$this->taoNhanVien();
        $p=PhongBan::create(['code'=>'EMPTY','name'=>'Phòng trống','status'=>'ACTIVE']);
        $this->actingAs($nv)->delete('/hr/departments/'.$p->id)->assertForbidden();
        $nv->update(['department_id'=>$p->id]);
        $this->actingAs($hr)->delete('/hr/departments/'.$p->id)->assertSessionHasErrors('operation');
        $nv->update(['department_id'=>null]);
        $this->delete('/hr/departments/'.$p->id)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('departments',['id'=>$p->id]);
    }
    public function test_man_hinh_moi_va_bao_cao_csv(): void
    {
        $hr=$this->taoNhanVien(VaiTro::HR); $admin=$this->taoNhanVien(VaiTro::PAYROLL); $nv=$this->taoNhanVien();
        $this->actingAs($hr)->get('/hr/attendance/edit')->assertOk()->assertSee('Tải dữ liệu công');
        $this->get('/hr/attendance/edit?employee_id='.$nv->id.'&date=2026-10-01')->assertOk()->assertSee('Lý do điều chỉnh');
        $this->get('/hr/reports?month=2026-10')->assertOk();
        $csv=$this->get('/hr/reports?month=2026-10&download=1'); $csv->assertDownload('bao-cao-hr-2026-10.csv');
        $this->assertStringContainsString($nv->full_name,$csv->streamedContent());
        $this->actingAs($nv)->get('/hr/reports?download=1')->assertForbidden();
        $this->actingAs($admin)->get('/payroll/accounts/'.$nv->id.'/edit')->assertOk();
        $this->get('/payroll/logs')->assertOk(); $this->get('/payroll/settings')->assertOk();
        $id=app(LuongService::class)->taoKy('2026-10',$admin->id); app(LuongService::class)->tinh($id,$admin->id);
        $this->get('/payroll/payrolls?month=2026-10')->assertOk()->assertSee('Xác nhận đã kiểm tra');
        $this->get('/payroll/payrolls/'.BangLuong::first()->id)->assertOk()->assertSee('Các khoản điều chỉnh');
    }
    public function test_phep_trung_dung_mot_ngay_va_cong_ngay_cuoi_thang(): void
    {
        $nv=$this->taoNhanVien(VaiTro::NHAN_VIEN,['base_salary'=>22000000]); $admin=$this->taoNhanVien(VaiTro::PAYROLL);
        $this->travelTo(\Carbon\Carbon::parse('2026-10-15 10:00:00'));
        $data=['start_date'=>'2026-10-20','end_date'=>'2026-10-20','leave_type'=>'ANNUAL','reason'=>'Nghỉ phép một ngày'];
        $this->actingAs($nv)->post('/my/leave',$data)->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/my/leave',$data)->assertSessionHasErrors('start_date');
        $this->assertDatabaseCount('pto_requests',1);
        $this->cong($nv,'2026-09-30');
        $s=app(LuongService::class); $id=$s->taoKy('2026-09',$admin->id); $s->tinh($id,$admin->id);
        $this->assertEquals(1000000,BangLuong::where('employee_id',$nv->id)->value('earned_salary'));
    }
    public function test_cai_moi_co_ky_lich_su_va_khong_tinh_de_phieu_da_phat_hanh(): void
    {
        $this->seed(\Database\Seeders\TuanHaiSeeder::class);
        $this->assertDatabaseCount('payroll_periods',3);
        $this->assertSame(0, ChamCong::whereDate('work_date', now()->toDateString())->count());
        $this->assertSame(0,BangLuong::whereNull('period_id')->count());
        $admin=NhanVien::where('email','payroll@example.com')->firstOrFail();
        $row=BangLuong::first(); $old=$row->toArray();
        $this->actingAs($admin)->post('/payroll/periods/'.$row->period_id.'/calculate')->assertSessionHasErrors('operation');
        $this->assertEquals($old,$row->fresh()->toArray());
        $this->get('/payroll/payrolls/'.$row->id)->assertOk()->assertSee('Kỳ đã chốt');
    }
}

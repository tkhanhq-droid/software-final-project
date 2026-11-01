<?php

namespace Tests\Feature;

use App\Models\{BangLuong, ChamCong, DonNghiPhep, NhanVien, PhongBan, VaiTro};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\TaoNhanVienMau;
use Tests\TestCase;

class TuanHaiTest extends TestCase
{
    use RefreshDatabase, TaoNhanVienMau;

    public function test_cong_ca_nhan_khong_lo_du_lieu_nguoi_khac_va_loc_thang(): void
    {
        $toi = $this->taoNhanVien();
        $khac = $this->taoNhanVien();
        ChamCong::create(['employee_id' => $toi->id, 'work_date' => '2026-10-10', 'total_hours' => 8]);
        ChamCong::create(['employee_id' => $khac->id, 'work_date' => '2026-10-11', 'total_hours' => 9]);
        $this->actingAs($toi)->get('/my/attendance?month=2026-10&employee_id='.$khac->id)
            ->assertOk()->assertSee('10/10/2026')->assertDontSee('11/10/2026');
        $this->get('/my/attendance?month=2026-09')->assertOk()->assertSee('Chưa có dữ liệu');
        $this->get('/my/attendance?month=bad')->assertSessionHasErrors('month');
    }

    public function test_gui_don_xac_thuc_so_huu_trang_thai_va_chan_trung_lich(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-10-13 09:00:00'));
        $toi = $this->taoNhanVien();
        $khac = $this->taoNhanVien();
        $data = ['leave_type' => 'ANNUAL', 'start_date' => now()->addDay()->toDateString(), 'end_date' => now()->addDays(2)->toDateString(), 'reason' => 'Việc gia đình', 'employee_id' => $khac->id, 'status' => 'APPROVED'];
        $this->actingAs($toi)->post('/my/leave', $data)->assertRedirect('/my/leave?year=2026');
        $this->assertDatabaseHas('pto_requests', ['employee_id' => $toi->id, 'status' => 'PENDING']);
        $this->assertDatabaseMissing('pto_requests', ['employee_id' => $khac->id]);
        $this->post('/my/leave', $data)->assertSessionHasErrors('start_date');
        $this->assertDatabaseCount('pto_requests', 1);
        $this->post('/my/leave', array_replace($data, ['end_date' => now()->toDateString()]))->assertSessionHasErrors('end_date');
        $this->post('/my/leave', array_replace($data, ['start_date' => now()->subDay()->toDateString()]))->assertSessionHasErrors('start_date');
        DonNghiPhep::create(['employee_id' => $khac->id, 'leave_type' => 'SICK', 'start_date' => '2026-01-01', 'end_date' => '2026-01-01', 'reason' => 'Ly do rieng tu']);
        $this->get('/my/leave')->assertOk()->assertDontSee('Ly do rieng tu');
    }

    public function test_phieu_luong_chi_hien_cua_chinh_minh_va_da_phat_hanh(): void
    {
        $toi = $this->taoNhanVien(); $khac = $this->taoNhanVien();
        $phieu = BangLuong::create(['employee_id' => $toi->id, 'period_month' => 9, 'period_year' => 2026, 'status' => 'FINALIZED', 'gross_salary' => 10000000, 'net_salary' => 9000000]);
        $nhap = BangLuong::create(['employee_id' => $toi->id, 'period_month' => 10, 'period_year' => 2026, 'status' => 'DRAFT']);
        $rieng = BangLuong::create(['employee_id' => $khac->id, 'period_month' => 9, 'period_year' => 2026, 'status' => 'FINALIZED']);
        $this->actingAs($toi)->get('/my/payslips')->assertOk()->assertSee('09/2026')->assertDontSee('10/2026');
        $this->get('/my/payslips/'.$phieu->id)->assertOk()->assertSee('9.000.000');
        $this->get('/my/payslips/'.$nhap->id)->assertNotFound();
        $this->get('/my/payslips/'.$rieng->id)->assertNotFound();
    }

    private function duLieuNhanVien(): array
    {
        return ['employee_code' => 'NEW001', 'full_name' => 'Nhân viên mới', 'email' => 'new@example.com',
            'department_id' => PhongBan::create(['code' => 'TECH', 'name' => 'Kỹ thuật', 'status' => 'ACTIVE'])->id,
            'position' => 'Lập trình viên', 'hire_date' => '2026-10-01', 'base_salary' => 12000000, 'status' => 'ACTIVE',
            'password' => 'Password@123', 'password_confirmation' => 'Password@123'];
    }

    public function test_hr_tao_sua_khoa_nhan_vien_khong_nang_quyen_hoac_mat_lich_su(): void
    {
        $hr = $this->taoNhanVien(VaiTro::HR); $data = $this->duLieuNhanVien();
        $this->actingAs($hr)->post('/hr/employees', $data + ['role_id' => $hr->role_id])->assertRedirect();
        $nv = NhanVien::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue($nv->coVaiTro(VaiTro::NHAN_VIEN));
        $this->assertTrue(Hash::check($data['password'], $nv->password_hash));
        ChamCong::create(['employee_id' => $nv->id, 'work_date' => '2026-10-01']);
        $this->put('/hr/employees/'.$nv->id, array_replace($data, ['password' => '', 'password_confirmation' => '', 'status' => 'INACTIVE', 'role_id' => $hr->role_id]))->assertRedirect();
        $this->assertSame('INACTIVE', $nv->fresh()->status);
        $this->assertTrue(Hash::check($data['password'], $nv->fresh()->password_hash));
        $this->assertDatabaseCount('timecards', 1);
        $this->get('/hr/employees?status=INACTIVE&q=NEW001')->assertOk()->assertSee('Nhân viên mới');
        $this->get('/hr/employees/'.$nv->id)->assertOk()->assertDontSee($nv->password_hash);
        $this->post('/hr/employees', $data)->assertSessionHasErrors(['email', 'employee_code']);
    }

    public function test_hr_khong_reset_mat_khau_quan_tri_va_chan_phong_ngung_hoat_dong(): void
    {
        $hr = $this->taoNhanVien(VaiTro::HR); $admin = $this->taoNhanVien(VaiTro::PAYROLL); $data = $this->duLieuNhanVien();
        $this->actingAs($hr)->get('/hr/employees/'.$admin->id.'/edit')->assertForbidden();
        $this->put('/hr/employees/'.$admin->id, $data)->assertForbidden();
        PhongBan::find($data['department_id'])->update(['status' => 'INACTIVE']);
        $this->post('/hr/employees', $data)->assertSessionHasErrors('department_id');
        $this->assertDatabaseMissing('employees', ['email' => 'new@example.com']);
    }

    public function test_quyen_truy_cap_cac_trang_quan_tri_va_khach(): void
    {
        foreach (['/my/attendance', '/my/leave', '/my/payslips', '/admin', '/hr/employees', '/payroll/accounts'] as $url) $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->taoNhanVien());
        foreach (['/admin', '/hr/employees', '/hr/leave', '/hr/attendance', '/payroll/payrolls', '/payroll/accounts', '/payroll/permissions', '/payroll/settings'] as $url) $this->get($url)->assertForbidden();
        $this->post('/hr/employees', [])->assertForbidden();
        $this->actingAs($this->taoNhanVien(VaiTro::HR));
        foreach (['/hr/employees', '/hr/employees/create', '/hr/leave', '/hr/attendance'] as $url) $this->get($url)->assertOk();
        $this->get('/payroll/accounts')->assertForbidden();
        $this->actingAs($this->taoNhanVien(VaiTro::PAYROLL));
        foreach (['/payroll/payrolls', '/payroll/accounts', '/payroll/permissions', '/payroll/settings'] as $url) $this->get($url)->assertOk();
        $this->get('/hr/employees')->assertForbidden();
    }
}

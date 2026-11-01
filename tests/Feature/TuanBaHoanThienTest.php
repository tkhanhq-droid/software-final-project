<?php

namespace Tests\Feature;

use App\Models\{ChamCong, DonNghiPhep, VaiTro};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoNhanVienMau;
use Tests\TestCase;

class TuanBaHoanThienTest extends TestCase
{
    use RefreshDatabase, TaoNhanVienMau;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-10-22 18:00:00'));
    }

    public function test_bo_loc_thang_rong_cua_bang_luong_dung_thang_hien_tai(): void
    {
        $this->actingAs($this->taoNhanVien(VaiTro::PAYROLL))
            ->get('/payroll/payrolls?month=')->assertOk()->assertViewHas('thang', '2026-10');
    }

    public function test_bao_cao_va_csv_dung_thang_hien_tai_khi_bo_loc_rong(): void
    {
        $this->actingAs($this->taoNhanVien(VaiTro::HR));
        $this->get('/hr/reports?month=')->assertOk()->assertViewHas('month', '2026-10');
        $this->get('/hr/reports?month=&download=1')->assertDownload('bao-cao-hr-2026-10.csv');
    }

    public function test_form_dieu_chinh_tai_dung_cong_hien_co_khi_ngay_rong(): void
    {
        $nv = $this->taoNhanVien();
        $cong = ChamCong::create(['employee_id' => $nv->id, 'work_date' => '2026-10-22',
            'check_in' => '2026-10-22 09:15:00', 'check_out' => '2026-10-22 16:45:00', 'total_hours' => 7.5]);
        $this->actingAs($this->taoNhanVien(VaiTro::HR))
            ->get('/hr/attendance/edit?employee_id='.$nv->id.'&date=')
            ->assertOk()->assertViewHas('banGhi', fn ($row) => $row?->id === $cong->id)
            ->assertSee('09:15')->assertSee('16:45');
        $this->assertEquals(7.5, $cong->fresh()->total_hours);
    }

    public function test_form_cong_yeu_cau_tai_nhan_vien_va_ngay_truoc_khi_luu(): void
    {
        $nv = $this->taoNhanVien();
        $this->actingAs($this->taoNhanVien(VaiTro::HR));
        $this->get('/hr/attendance/edit')->assertOk()->assertSee('Tải dữ liệu công')
            ->assertDontSee('Lưu công');
        $this->get('/hr/attendance/edit?employee_id='.$nv->id.'&date=2026-10-21')
            ->assertOk()->assertSee('Chưa có bản ghi')->assertSee('Lưu công')
            ->assertSee('name="employee_id" value="'.$nv->id.'"', false)
            ->assertSee('name="work_date" value="2026-10-21"', false);
    }

    public function test_khong_gui_don_nghi_truoc_ngay_vao_lam(): void
    {
        $nv = $this->taoNhanVien(VaiTro::NHAN_VIEN, ['hire_date' => '2026-11-02']);
        $this->actingAs($nv)->post('/my/leave', [
            'start_date' => '2026-10-26', 'end_date' => '2026-11-03',
            'leave_type' => 'ANNUAL', 'reason' => 'Xin nghỉ việc gia đình',
        ])->assertSessionHasErrors('start_date');
        $this->assertDatabaseCount('pto_requests', 0);
        $this->assertDatabaseCount('pto_request_days', 0);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_doi_nhan_vien_tai_lai_gio_va_chi_luu_dung_ban_ghi_da_chon(): void
    {
        $a = $this->taoNhanVien();
        $b = $this->taoNhanVien();
        foreach ([$a, $b] as $nv) {
            ChamCong::create(['employee_id' => $nv->id, 'work_date' => '2026-10-21',
                'check_in' => '2026-10-21 08:30:00', 'check_out' => '2026-10-21 16:30:00', 'total_hours' => 8]);
        }
        $url = '/hr/attendance/edit?employee_id='.$b->id.'&date=2026-10-21';
        $this->actingAs($this->taoNhanVien(VaiTro::HR))->get($url)
            ->assertOk()->assertViewHas('banGhi', fn ($row) => $row->employee_id === $b->id);
        $data = ['employee_id' => $b->id, 'work_date' => '2026-10-21',
            'check_in' => '09:00', 'check_out' => '16:00', 'reason' => ''];
        $this->from($url)->post('/hr/attendance', $data)->assertRedirect($url)->assertSessionHasErrors('reason');
        $this->get($url)->assertOk()->assertSee('value="09:00"', false)->assertSee('value="16:00"', false);
        $this->assertDatabaseHas('timecards', ['employee_id' => $b->id, 'total_hours' => 8]);
        $data['reason'] = 'Đối chiếu giờ thực tế';
        $this->post('/hr/attendance', $data)->assertRedirect('/hr/attendance?date=2026-10-21')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('timecards', ['employee_id' => $a->id, 'total_hours' => 8]);
        $this->assertDatabaseHas('timecards', ['employee_id' => $b->id, 'total_hours' => 7]);
        $this->assertDatabaseCount('timecards', 2);
        $this->assertDatabaseHas('activity_logs', ['action' => 'attendance.correct']);
        $this->actingAs($b)->get('/my/notifications')->assertOk()->assertSee('HR đã cập nhật công ngày 2026-10-21');
    }

    public function test_bo_loc_thang_sai_dinh_dang_bi_chan_va_nhan_vien_khong_truy_cap_duoc(): void
    {
        $nv = $this->taoNhanVien();
        $this->actingAs($nv)->get('/payroll/payrolls?month=')->assertForbidden();
        $this->get('/hr/reports?month=')->assertForbidden();
        $this->get('/hr/attendance/edit?employee_id='.$nv->id)->assertForbidden();
        $this->actingAs($this->taoNhanVien(VaiTro::PAYROLL))->from('/payroll/payrolls')
            ->get('/payroll/payrolls?month=2026-99')->assertRedirect('/payroll/payrolls')->assertSessionHasErrors('month');
        $this->actingAs($this->taoNhanVien(VaiTro::HR))->from('/hr/reports')
            ->get('/hr/reports?month=abc')->assertRedirect('/hr/reports')->assertSessionHasErrors('month');
    }

    public function test_co_the_gui_don_bat_dau_dung_ngay_vao_lam(): void
    {
        $nv = $this->taoNhanVien(VaiTro::NHAN_VIEN, ['hire_date' => '2026-11-02']);
        $this->actingAs($nv)->post('/my/leave', [
            'start_date' => '2026-11-02', 'end_date' => '2026-11-02',
            'leave_type' => 'ANNUAL', 'reason' => 'Xin nghỉ việc gia đình',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pto_requests', ['employee_id' => $nv->id, 'status' => 'PENDING']);
    }

    public function test_kiem_tra_lai_ngay_vao_lam_khi_hr_duyet_don_cu(): void
    {
        $nv = $this->taoNhanVien(VaiTro::NHAN_VIEN, ['hire_date' => '2026-10-01']);
        $hr = $this->taoNhanVien(VaiTro::HR);
        $this->actingAs($nv)->post('/my/leave', [
            'start_date' => '2026-10-26', 'end_date' => '2026-10-26',
            'leave_type' => 'ANNUAL', 'reason' => 'Xin nghỉ việc gia đình',
        ])->assertSessionHasNoErrors();
        $don = DonNghiPhep::firstOrFail();
        // Giả lập hồ sơ được cập nhật sau khi nhân viên đã gửi đơn.
        $nv->update(['hire_date' => '2026-11-02']);
        $this->actingAs($hr)->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED'])
            ->assertSessionHasErrors('decision');
        $this->assertSame('PENDING', $don->fresh()->status);
        $this->assertDatabaseCount('employee_notifications', 0);
        $this->assertSame(0, DB::table('activity_logs')->where('action', 'leave.review')->count());
        // HR vẫn phải từ chối được đơn không hợp lệ để nhân viên sửa và gửi lại.
        $this->put('/hr/leave/'.$don->id, ['decision' => 'REJECTED', 'review_note' => 'Ngày nghỉ trước ngày vào làm'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('REJECTED', $don->fresh()->status);
    }
}

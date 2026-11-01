<?php

namespace Tests\Feature;

use App\Models\{DonNghiPhep, NhanVien, VaiTro};
use App\Services\NghiPhepService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoNhanVienMau;
use Tests\TestCase;

class DuyetNghiPhepTest extends TestCase
{
    use RefreshDatabase, TaoNhanVienMau;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-10-13 09:00:00'));
    }
    private function taoDon(NhanVien $nv, string $tu = '2026-10-16', string $den = '2026-10-19', string $loai = 'ANNUAL'): DonNghiPhep
    {
        return app(NghiPhepService::class)->guiDon($nv, ['start_date' => $tu, 'end_date' => $den, 'leave_type' => $loai, 'reason' => 'Công việc gia đình']);
    }
    private function soDu(NhanVien $nv, int $nam = 2026): array { return app(NghiPhepService::class)->soDu($nv->id, $nam); }

    public function test_luong_gui_hr_duyet_nhan_vien_nhan_ket_qua_va_so_du(): void
    {
        $nv = $this->taoNhanVien(); $hr = $this->taoNhanVien(VaiTro::HR);
        $this->actingAs($nv)->post('/my/leave', ['start_date' => '2026-10-16', 'end_date' => '2026-10-19', 'leave_type' => 'ANNUAL', 'reason' => 'Việc gia đình'])->assertRedirect();
        $don = DonNghiPhep::firstOrFail();
        $this->assertSame(12, $this->soDu($nv)['conLai']);
        $this->assertSame(2, $this->soDu($nv)['dangCho']);
        $this->actingAs($hr)->get('/hr/leave')->assertOk()->assertSee('Việc gia đình')->assertSee('/hr/leave/'.$don->id);
        $this->get('/hr/leave/'.$don->id)->assertOk()->assertSee('2 ngày');
        $this->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED', 'review_note' => 'Đồng ý, đã bố trí người thay'])->assertRedirect('/hr/leave/'.$don->id);
        $this->assertDatabaseHas('pto_requests', ['id' => $don->id, 'status' => 'APPROVED', 'approved_by' => $hr->id]);
        $this->assertNotNull($don->fresh()->approved_at);
        $this->assertSame(10, $this->soDu($nv)['conLai']);
        $this->assertSame(0, $this->soDu($nv)['dangCho']);
        $this->actingAs($nv)->get('/my/leave')->assertOk()->assertSee($hr->full_name)->assertSee('Đồng ý, đã bố trí người thay')->assertSee('13/10/2026 09:00');
    }

    public function test_tu_choi_can_ly_do_va_khong_tru_phep(): void
    {
        $nv = $this->taoNhanVien(); $hr = $this->taoNhanVien(VaiTro::HR); $don = $this->taoDon($nv);
        $this->actingAs($hr)->put('/hr/leave/'.$don->id, ['decision' => 'REJECTED', 'review_note' => '   '])->assertSessionHasErrors('review_note');
        $this->assertSame('PENDING', $don->fresh()->status);
        $this->put('/hr/leave/'.$don->id, ['decision' => 'REJECTED', 'review_note' => 'Cần bố trí lại lịch'])->assertRedirect();
        $this->assertSame(12, $this->soDu($nv)['conLai']);
        $this->assertSame(0, $this->soDu($nv)['dangCho']);
        $this->actingAs($nv)->get('/my/leave')->assertOk()->assertSee('Cần bố trí lại lịch')->assertSee('Từ chối');
    }

    public function test_chan_xu_ly_lap_va_khong_doi_ket_qua_cu(): void
    {
        $nv = $this->taoNhanVien(); $hr = $this->taoNhanVien(VaiTro::HR); $don = $this->taoDon($nv);
        $this->actingAs($hr)->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED'])->assertRedirect();
        $this->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED'])->assertSessionHasErrors('decision');
        $this->put('/hr/leave/'.$don->id, ['decision' => 'REJECTED', 'review_note' => 'Đổi ý'])->assertSessionHasErrors('decision');
        $this->assertSame('APPROVED', $don->fresh()->status);
        $this->assertSame(10, $this->soDu($nv)['conLai']);
    }

    public function test_khong_du_phep_giu_nguyen_don_va_nguoi_xu_ly(): void
    {
        $nv = $this->taoNhanVien(); $hr = $this->taoNhanVien(VaiTro::HR);
        $don1 = $this->taoDon($nv); $don2 = $this->taoDon($nv, '2026-10-20', '2026-10-21');
        DB::table('leave_balances')->where('employee_id', $nv->id)->update(['entitled_days' => 3]);
        $this->actingAs($hr)->put('/hr/leave/'.$don1->id, ['decision' => 'APPROVED'])->assertRedirect();
        $this->put('/hr/leave/'.$don2->id, ['decision' => 'APPROVED'])->assertSessionHasErrors('decision');
        $this->assertSame(1, $this->soDu($nv)['conLai']);
        $this->assertSame('PENDING', $don2->fresh()->status);
        $this->assertNull($don2->fresh()->approved_by);
        $this->assertNull($don2->fresh()->approved_at);
    }

    public function test_don_qua_nam_chia_dung_va_khong_du_mot_nam_thi_khong_tru_nam_nao(): void
    {
        $nv = $this->taoNhanVien(); $hr = $this->taoNhanVien(VaiTro::HR);
        $don = $this->taoDon($nv, '2026-12-31', '2027-01-04');
        $this->assertDatabaseHas('pto_request_days', ['request_id' => $don->id, 'year' => 2026, 'days' => 1]);
        $this->assertDatabaseHas('pto_request_days', ['request_id' => $don->id, 'year' => 2027, 'days' => 2]);
        DB::table('leave_balances')->where('employee_id', $nv->id)->where('year', 2027)->update(['entitled_days' => 1]);
        $this->actingAs($hr)->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED'])->assertSessionHasErrors('decision');
        $this->assertSame(12, $this->soDu($nv)['conLai']);
        DB::table('leave_balances')->where('employee_id', $nv->id)->where('year', 2027)->update(['entitled_days' => 12]);
        $this->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED'])->assertRedirect();
        $this->assertSame(11, $this->soDu($nv)['conLai']);
        $this->assertSame(10, $this->soDu($nv, 2027)['conLai']);
        $this->actingAs($nv)->get('/my/leave?year=2027')->assertOk()->assertSee('31/12/2026');
    }

    public function test_nghi_om_va_khong_luong_khong_tru_phep_nam(): void
    {
        $nv = $this->taoNhanVien(); $hr = $this->taoNhanVien(VaiTro::HR);
        foreach (['SICK' => '2026-10-20', 'UNPAID' => '2026-10-21'] as $loai => $ngay) {
            $don = $this->taoDon($nv, $ngay, $ngay, $loai);
            $this->actingAs($hr)->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED'])->assertRedirect();
        }
        $this->assertSame(12, $this->soDu($nv)['conLai']);
    }

    public function test_khong_duoc_tu_duyet_hoac_dung_sai_vai_tro(): void
    {
        $nv = $this->taoNhanVien(); $hr = $this->taoNhanVien(VaiTro::HR); $don = $this->taoDon($nv);
        $this->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED'])->assertRedirect('/login');
        foreach ([$nv, $this->taoNhanVien(VaiTro::PAYROLL)] as $user) {
            $this->actingAs($user)->get('/hr/leave/'.$don->id)->assertForbidden();
            $this->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED'])->assertForbidden();
        }
        $donHr = $this->taoDon($hr);
        $this->actingAs($hr)->put('/hr/leave/'.$donHr->id, ['decision' => 'APPROVED'])->assertForbidden();
        $this->assertSame('PENDING', $donHr->fresh()->status);
        $this->actingAs($this->taoNhanVien(VaiTro::HR))->put('/hr/leave/'.$donHr->id, ['decision' => 'APPROVED'])->assertRedirect();
    }

    public function test_duyet_co_csrf_va_khong_nhan_nguoi_duyet_tu_form(): void
    {
        $nv = $this->taoNhanVien(); $hr = $this->taoNhanVien(VaiTro::HR); $don = $this->taoDon($nv);
        $this->actingAs($hr)->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED', 'approved_by' => $nv->id, 'approved_at' => '2000-01-01'])->assertRedirect();
        $this->assertSame($hr->id, $don->fresh()->approved_by);
        $this->assertSame(2026, $don->fresh()->approved_at->year);
        $this->app->instance('env', 'local');
        $this->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED'])->assertStatus(419);
    }

    public function test_chan_don_chi_cuoi_tuan_va_khoang_qua_dai(): void
    {
        $this->actingAs($this->taoNhanVien());
        $data = ['leave_type' => 'ANNUAL', 'reason' => 'Xin nghỉ', 'start_date' => '2026-10-17', 'end_date' => '2026-10-18'];
        $this->post('/my/leave', $data)->assertSessionHasErrors('end_date');
        $this->post('/my/leave', array_replace($data, ['end_date' => '2028-12-31']))->assertSessionHasErrors('end_date');
        $this->assertDatabaseCount('pto_requests', 0);
    }

    public function test_migration_ghi_nhan_ngay_cua_don_cu_khong_che_nguoi_duyet(): void
    {
        $nv = $this->taoNhanVien();
        // Mô phỏng schema ngay trước migration mới bằng DB test riêng.
        \Illuminate\Support\Facades\Schema::drop('pto_request_days');
        \Illuminate\Support\Facades\Schema::drop('leave_balances');
        \Illuminate\Support\Facades\Schema::table('pto_requests', fn ($t) => $t->dropColumn('review_note'));
        $don = DonNghiPhep::create(['employee_id' => $nv->id, 'leave_type' => 'ANNUAL', 'start_date' => '2026-10-16', 'end_date' => '2026-10-19', 'status' => 'APPROVED']);
        (require database_path('migrations/2026_10_13_000002_add_leave_review_and_balances.php'))->up();
        $this->assertSame(10, $this->soDu($nv)['conLai']);
        $this->assertNull($don->fresh()->approved_by);
    }

    public function test_chan_duyet_don_cu_trung_voi_don_da_duyet(): void
    {
        $nv = $this->taoNhanVien(); $hr = $this->taoNhanVien(VaiTro::HR);
        $don = $this->taoDon($nv);
        $donCu = DonNghiPhep::create(['employee_id' => $nv->id, 'leave_type' => 'ANNUAL', 'start_date' => '2026-10-19',
            'end_date' => '2026-10-20', 'status' => 'PENDING']);
        $this->actingAs($hr)->put('/hr/leave/'.$don->id, ['decision' => 'APPROVED'])->assertRedirect();
        $this->put('/hr/leave/'.$donCu->id, ['decision' => 'APPROVED'])->assertSessionHasErrors('decision');
        $this->assertSame('PENDING', $donCu->fresh()->status);
        $this->assertSame(10, $this->soDu($nv)['conLai']);
    }
}

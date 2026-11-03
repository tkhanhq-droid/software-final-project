<?php

namespace Tests\Feature;

use App\Models\{BangLuong, VaiTro};
use App\Services\LuongService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoNhanVienMau;
use Tests\TestCase;

class XuatBangLuongTest extends TestCase
{
    use RefreshDatabase, TaoNhanVienMau;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-10-28 10:00:00'));
    }

    private function kyDaChot(): array
    {
        $admin = $this->taoNhanVien(VaiTro::PAYROLL);
        $nv = $this->taoNhanVien(VaiTro::NHAN_VIEN, ['full_name' => 'Nguyễn An, "A"', 'base_salary' => 26000000]);
        $s = app(LuongService::class);
        $id = $s->taoKy('2026-09', $admin->id);
        $s->tinh($id, $admin->id);
        $row = BangLuong::where('period_id', $id)->where('employee_id', $nv->id)->firstOrFail();
        $s->sua($row->id, ['allowance'=>1000, 'bonus'=>500, 'tax'=>100, 'insurance'=>200, 'other_deductions'=>50, 'adjustment_note'=>'Dữ liệu đối chiếu'], $admin->id);
        $s->duyet($id, $admin->id);
        $s->chot($id, $admin->id);
        return [$admin, $nv, $id];
    }

    private function docCsv(string $content): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $f = fopen('php://memory', 'r+');
        fwrite($f, substr($content, 3));
        rewind($f);
        $rows = [];
        while (($row = fgetcsv($f, 0, ',', '"', '')) !== false) $rows[] = $row;
        fclose($f);
        return $rows;
    }

    public function test_csv_dung_so_tien_tieng_viet_va_snapshot_sau_doi_ho_so(): void
    {
        [$admin, $nv, $id] = $this->kyDaChot();
        $oldCode = $nv->employee_code;
        $nv->update(['full_name'=>'Tên mới', 'employee_code'=>'NEWCODE', 'base_salary'=>90000000]);
        $before = BangLuong::where('period_id', $id)->get()->toArray();
        $response = $this->actingAs($admin)->get("/payroll/periods/$id/export");
        $response->assertOk()->assertDownload('bang-luong-2026-09.csv');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $rows = $this->docCsv($response->streamedContent());
        $this->assertCount(3, $rows);
        $this->assertSame(['Kỳ lương', 'Mã NV', 'Họ tên', 'Ngày công', 'Lương cơ bản', 'Lương theo công', 'Phụ cấp', 'Thưởng khác', 'Tổng thu nhập', 'Thuế', 'Bảo hiểm', 'Khấu trừ khác', 'Thực nhận', 'Thưởng chuyên cần', 'Phép năm hưởng lương (ngày)', 'Nghỉ không lương (ngày)', 'Nghỉ ốm (ngày)', 'Vắng chưa có phép được duyệt (ngày)', 'Thiếu giờ đi làm (giờ)'], $rows[0]);
        $this->assertSame('2026-09', $rows[2][0]);
        $this->assertSame($oldCode, $rows[2][1]);
        $this->assertSame('Nguyễn An, "A"', $rows[2][2]);
        $this->assertEquals(26000000, $rows[2][4]);
        $this->assertEquals(1500, $rows[2][8]);
        $this->assertEquals(1150, $rows[2][12]);
        $this->assertSame($before, BangLuong::where('period_id', $id)->get()->toArray());
        $this->get('/payroll/payrolls?month=2026-09')->assertSee('Tải CSV đã chốt')->assertSee("/payroll/periods/$id/export", false);
    }

    public function test_chan_khach_hr_va_nhan_vien(): void
    {
        [$admin, $nv, $id] = $this->kyDaChot();
        $this->get("/payroll/periods/$id/export")->assertRedirect('/login');
        $this->actingAs($nv)->get("/payroll/periods/$id/export")->assertForbidden();
        $this->actingAs($this->taoNhanVien(VaiTro::HR))->get("/payroll/periods/$id/export")->assertForbidden();
    }

    public function test_chan_moi_trang_thai_chua_chot_va_ky_khong_ton_tai(): void
    {
        [$admin, , $id] = $this->kyDaChot();
        $this->actingAs($admin);
        foreach (['DRAFT', 'CALCULATED', 'REVIEWED'] as $status) {
            DB::table('payroll_periods')->where('id', $id)->update(['status'=>$status]);
            $this->from('/payroll/payrolls?month=2026-09')->get("/payroll/periods/$id/export")->assertRedirect()->assertSessionHasErrors('operation');
            $this->get('/payroll/payrolls?month=2026-09')->assertDontSee('Tải CSV đã chốt');
        }
        $this->get('/payroll/periods/99999/export')->assertNotFound();
    }

    public function test_xuat_toan_bo_khong_bi_gioi_han_phan_trang_va_khong_lan_ky(): void
    {
        for ($i=0; $i<16; $i++) $this->taoNhanVien();
        [$admin, , $id] = $this->kyDaChot();
        $s = app(LuongService::class);
        $other = $s->taoKy('2026-08', $admin->id);
        $s->tinh($other, $admin->id);
        $rows = $this->docCsv($this->actingAs($admin)->get("/payroll/periods/$id/export")->assertOk()->streamedContent());
        $this->assertCount(19, $rows);
        foreach (array_slice($rows, 1) as $row) $this->assertSame('2026-09', $row[0]);
    }

    public function test_chong_cong_thuc_csv_va_giu_dung_dau_phay_xuong_dong(): void
    {
        [$admin, , $id] = $this->kyDaChot();
        foreach (['=1+1', '+SUM(1,2)', '-1+2', '@SUM(1,2)', "\t=1+1", "  =1+1", "\r=1+1", "\n=1+1"] as $text) {
            BangLuong::where('period_id', $id)->update(['employee_name'=>$text, 'employee_code_snapshot'=>$text]);
            $rows = $this->docCsv($this->actingAs($admin)->get("/payroll/periods/$id/export")->streamedContent());
            $this->assertSame("'".$text, $rows[1][1]);
            $this->assertSame("'".$text, $rows[1][2]);
        }
    }

    public function test_chan_ky_rong_hoac_co_phieu_chua_chot(): void
    {
        [$admin, , $id] = $this->kyDaChot();
        BangLuong::where('period_id', $id)->update(['status'=>'DRAFT']);
        $this->actingAs($admin)->get("/payroll/periods/$id/export")->assertSessionHasErrors('operation');
        BangLuong::where('period_id', $id)->delete();
        $this->get("/payroll/periods/$id/export")->assertSessionHasErrors('operation');
    }
}

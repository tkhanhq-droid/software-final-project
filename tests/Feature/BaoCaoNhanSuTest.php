<?php

namespace Tests\Feature;

use App\Models\{ChamCong, DonNghiPhep, PhongBan, VaiTro};
use App\Services\BaoCaoNhanSuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoNhanVienMau;
use Tests\TestCase;

class BaoCaoNhanSuTest extends TestCase
{
    use RefreshDatabase, TaoNhanVienMau;

    private function duLieu(): array
    {
        $pb = PhongBan::create(['code'=>'KT', 'name'=>'Kỹ thuật', 'status'=>'INACTIVE']);
        $hr = $this->taoNhanVien(VaiTro::HR);
        $a = $this->taoNhanVien(VaiTro::NHAN_VIEN, ['department_id'=>$pb->id, 'full_name'=>'An, "A"']);
        $b = $this->taoNhanVien(VaiTro::NHAN_VIEN, ['department_id'=>$pb->id, 'status'=>'INACTIVE']);
        foreach ([['2026-10-01', 8], ['2026-10-31', 4], ['2026-09-30', 9], ['2026-11-01', 9]] as [$day, $hours]) {
            ChamCong::create(['employee_id'=>$a->id, 'work_date'=>$day, 'total_hours'=>$hours]);
        }
        foreach ([
            ['2026-09-30', '2026-10-01', 'PENDING'],
            ['2026-10-31', '2026-11-02', 'PENDING'],
            ['2026-09-01', '2026-09-30', 'PENDING'],
            ['2026-11-01', '2026-11-03', 'PENDING'],
            ['2026-10-10', '2026-10-10', 'APPROVED'],
        ] as [$start, $end, $status]) {
            DonNghiPhep::create(['employee_id'=>$a->id, 'start_date'=>$start, 'end_date'=>$end, 'status'=>$status, 'leave_type'=>'ANNUAL', 'reason'=>'Dữ liệu thử']);
        }
        return [$hr, $a, $b, $pb];
    }

    public function test_tong_hop_khong_nhan_ban_gio_va_dung_bien_thang(): void
    {
        [$hr, $a] = $this->duLieu();
        $response = $this->actingAs($hr)->get('/hr/reports?month=2026-10')->assertOk();
        $rows = $response->viewData('rows');
        $row = $rows->firstWhere('employee_code', $a->employee_code);
        $this->assertEquals(12, $row['hours']);
        $this->assertSame(2, $row['pending']);
        $this->assertEquals(['employees'=>3, 'hours'=>12, 'pending'=>2], $response->viewData('tongHop'));
        $this->assertSame('Chưa phân phòng', $rows->firstWhere('employee_code', $hr->employee_code)['department']);
        $response->assertSee('ngừng hoạt động')->assertSee('Áp dụng bộ lọc');
    }

    public function test_bo_loc_ket_hop_va_csv_khop_man_hinh(): void
    {
        [$hr, $a, , $pb] = $this->duLieu();
        $filters = ['month'=>'2026-10', 'department_id'=>$pb->id, 'status'=>'ACTIVE', 'pending_only'=>1];
        $url = '/hr/reports?'.http_build_query($filters);
        $response = $this->actingAs($hr)->get($url)->assertOk();
        $this->assertSame([$a->employee_code], $response->viewData('rows')->pluck('employee_code')->all());
        preg_match('/href="([^"]*download=1[^"]*)"/', $response->getContent(), $match);
        $download = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
        parse_str(parse_url($download, PHP_URL_QUERY), $exportFilters);
        $this->assertEquals($filters+['download'=>1], $exportFilters);
        $csv = $this->get($download)->assertOk()->assertDownload('bao-cao-hr-2026-10.csv')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $f = fopen('php://memory', 'r+');
        fwrite($f, substr($csv, 3)); rewind($f);
        $this->assertCount(5, fgetcsv($f, 0, ',', '"', ''));
        $line = fgetcsv($f, 0, ',', '"', '');
        $this->assertSame($a->employee_code, $line[0]);
        $this->assertSame('An, "A"', $line[1]);
        $this->assertEquals(12, $line[3]);
        $this->assertSame('2', $line[4]);
        $this->assertFalse(fgetcsv($f, 0, ',', '"', ''));
        fclose($f);
    }

    public function test_nhan_vien_ngung_hoat_dong_va_bo_loc_khong_co_ket_qua(): void
    {
        [$hr, , $b, $pb] = $this->duLieu();
        $url = '/hr/reports?month=2026-10&department_id='.$pb->id.'&status=INACTIVE';
        $response = $this->actingAs($hr)->get($url)->assertOk();
        $this->assertSame([$b->employee_code], $response->viewData('rows')->pluck('employee_code')->all());
        $this->assertEquals(['employees'=>1, 'hours'=>0, 'pending'=>0], $response->viewData('tongHop'));
        $empty = $this->get($url.'&pending_only=1')->assertOk()->assertSee('Không có nhân viên phù hợp bộ lọc.');
        $this->assertEquals(['employees'=>0, 'hours'=>0, 'pending'=>0], $empty->viewData('tongHop'));
        $csv = $this->get($url.'&pending_only=1&download=1')->streamedContent();
        $this->assertCount(1, explode("\n", trim(substr($csv, 3))));
    }

    public function test_validation_va_quyen_cho_ca_trang_va_csv(): void
    {
        [$hr, $a] = $this->duLieu();
        $this->get('/hr/reports?download=1')->assertRedirect('/login');
        foreach ([$a, $this->taoNhanVien(VaiTro::PAYROLL)] as $actor) {
            $this->actingAs($actor)->get('/hr/reports')->assertForbidden();
            $this->get('/hr/reports?download=1')->assertForbidden();
        }
        $this->actingAs($hr);
        foreach (['department_id'=>99999, 'status'=>'UNKNOWN', 'pending_only'=>'yes', 'month'=>'2026-99'] as $key=>$value) {
            $this->get('/hr/reports?'.http_build_query([$key=>$value, 'download'=>1]))->assertSessionHasErrors($key);
        }
    }

    public function test_csv_chan_cong_thuc_sau_khoang_trang(): void
    {
        [$hr, $a] = $this->duLieu();
        $a->update(['full_name'=>'  =1+1']);
        $csv = $this->actingAs($hr)->get('/hr/reports?month=2026-10&pending_only=1&download=1')
            ->assertOk()->streamedContent();
        $this->assertStringContainsString("'  =1+1", $csv);
    }

    public function test_so_truy_van_tong_hop_khong_tang_theo_so_nhan_vien(): void
    {
        $this->duLieu();
        $s = app(BaoCaoNhanSuService::class);
        DB::enableQueryLog();
        try {
            DB::flushQueryLog();
            $this->assertCount(3, $s->danhSach('2026-10', []));
            $small = count(DB::getQueryLog());
            for ($i=0; $i<20; $i++) $this->taoNhanVien();
            DB::flushQueryLog();
            $this->assertCount(23, $s->danhSach('2026-10', []));
            $this->assertSame($small, count(DB::getQueryLog()));
            $this->assertSame(1, $small);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }
}

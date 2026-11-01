<?php

namespace Tests\Feature;

use App\Models\PhongBan;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TaoNhanVienMau;
use Tests\TestCase;

class PhongBanTest extends TestCase
{
    use TaoNhanVienMau, RefreshDatabase;

    public function test_hr_them_xem_sua_ngung_phong_ban_ma_giu_nhan_vien(): void
    {
        $hr = $this->taoNhanVien(VaiTro::HR);
        $this->actingAs($hr)->get('/hr/departments')->assertOk()->assertSee('Không tìm thấy');
        $this->get('/hr/departments/create')->assertOk();
        $this->post('/hr/departments', ['code' => ' hr ', 'name' => 'Nhân sự', 'status' => 'ACTIVE'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $phongBan = PhongBan::where('code', 'HR')->firstOrFail();
        $hr->update(['department_id' => $phongBan->id]);
        $this->get('/hr/departments/'.$phongBan->id)->assertOk()->assertSee($hr->employee_code);
        $this->get('/hr/departments/'.$phongBan->id.'/edit')->assertOk();
        $this->put('/hr/departments/'.$phongBan->id, [
            'code' => 'HR', 'name' => 'Nhân sự và hành chính', 'status' => 'INACTIVE',
            'id' => 999, 'created_at' => '2000-01-01',
        ])->assertSessionHasNoErrors()->assertRedirect('/hr/departments/'.$phongBan->id);
        $this->assertDatabaseHas('departments', ['id' => $phongBan->id, 'status' => 'INACTIVE']);
        $this->assertSame($phongBan->id, $hr->fresh()->department_id);
        $this->assertNotSame('2000-01-01', $phongBan->fresh()->created_at->toDateString());
    }

    public static function vaiTroKhongPhaiHR(): array
    {
        return [[VaiTro::NHAN_VIEN], [VaiTro::PAYROLL]];
    }

    #[DataProvider('vaiTroKhongPhaiHR')]
    public function test_nguoi_khong_phai_hr_khong_doc_ghi_phong_ban_qua_url(string $vaiTro): void
    {
        $phongBan = PhongBan::create(['code' => 'HR', 'name' => 'Nhân sự', 'status' => 'ACTIVE']);
        $nhanVien = $this->taoNhanVien($vaiTro);
        $this->actingAs($nhanVien);
        foreach (['/hr/departments', '/hr/departments/create', '/hr/departments/'.$phongBan->id, '/hr/departments/'.$phongBan->id.'/edit'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/hr/departments', ['code' => 'HACK', 'name' => 'Forbidden', 'status' => 'ACTIVE'])->assertForbidden();
        $this->put('/hr/departments/'.$phongBan->id, ['code' => 'HR', 'name' => 'Forbidden', 'status' => 'ACTIVE'])->assertForbidden();
        $this->assertDatabaseCount('departments', 1);
        $this->assertSame('Nhân sự', $phongBan->fresh()->name);
        // Policy độc lập vẫn từ chối, không chỉ dựa vào route middleware.
        $this->assertFalse(Gate::forUser($nhanVien)->allows('update', $phongBan));
        $this->get('/profile')->assertDontSee('>Phòng ban</a>', false);
    }

    public function test_tu_choi_ma_trung_khi_them_va_sua(): void
    {
        $phongBanA = PhongBan::create(['code' => 'HR', 'name' => 'Nhân sự', 'status' => 'ACTIVE']);
        $phongBanB = PhongBan::create(['code' => 'IT', 'name' => 'Kỹ thuật', 'status' => 'ACTIVE']);
        $this->actingAs($this->taoNhanVien(VaiTro::HR));
        $this->post('/hr/departments', ['code' => 'hr', 'name' => 'Trùng mã', 'status' => 'ACTIVE'])
            ->assertSessionHasErrors('code');
        $this->put('/hr/departments/'.$phongBanB->id, ['code' => $phongBanA->code, 'name' => 'Trùng mã', 'status' => 'ACTIVE'])
            ->assertSessionHasErrors('code');
        $this->assertDatabaseCount('departments', 2);
        $this->assertSame('IT', $phongBanB->fresh()->code);
    }

    public function test_tu_choi_du_lieu_phong_ban_khong_hop_le(): void
    {
        $this->actingAs($this->taoNhanVien(VaiTro::HR))
            ->post('/hr/departments', ['code' => '<script>', 'name' => ' ', 'status' => 'ADMIN'])
            ->assertSessionHasErrors(['code', 'name', 'status']);
        $this->assertDatabaseCount('departments', 0);
    }

    public function test_ket_hop_tim_kiem_trang_thai_va_phan_trang(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            PhongBan::create(['code' => 'IT'.$i, 'name' => 'Kỹ thuật '.$i, 'status' => 'ACTIVE']);
        }
        PhongBan::create(['code' => 'IT_OLD', 'name' => 'Phòng đã ngừng', 'status' => 'INACTIVE']);
        PhongBan::create(['code' => 'HR', 'name' => 'Nhân sự', 'status' => 'ACTIVE']);
        $this->actingAs($this->taoNhanVien(VaiTro::HR))->get('/hr/departments?q=IT&status=ACTIVE')
            ->assertOk()->assertViewHas('danhSachPhongBan', fn ($ketQua) => $ketQua->total() === 12 && $ketQua->count() === 10)
            ->assertDontSee('Phòng đã ngừng')->assertSee('q=IT&amp;status=ACTIVE&amp;page=2', false);
        $this->get('/hr/departments?q=IT&status=ACTIVE&page=2')
            ->assertOk()->assertViewHas('danhSachPhongBan', fn ($ketQua) => $ketQua->count() === 2);
    }

    public function test_ten_phong_ban_duoc_escape_va_id_khong_co_tra_404(): void
    {
        $phongBan = PhongBan::create(['code' => 'XSS', 'name' => '<script>alert(1)</script>', 'status' => 'ACTIVE']);
        $this->actingAs($this->taoNhanVien(VaiTro::HR))->get('/hr/departments/'.$phongBan->id)
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $this->get('/hr/departments/99999')->assertNotFound();
    }
}

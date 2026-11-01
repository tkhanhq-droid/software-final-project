<?php

namespace Tests\Feature;

use App\Models\NhanVien;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TaoNhanVienMau;
use Tests\TestCase;

class DangNhapTest extends TestCase
{
    use TaoNhanVienMau, RefreshDatabase;

    public function test_khach_duoc_chuyen_ve_login_va_form_co_csrf(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->get('/hr/departments')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('name="_token"', false);
    }

    public function test_nhan_vien_hoat_dong_dang_nhap_bang_password_hash(): void
    {
        $nhanVien = $this->taoNhanVien();
        $this->post('/login', ['email' => '  PERSON1@EXAMPLE.COM ', 'password' => 'Password@123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($nhanVien);
        $this->assertNotNull(session('last_activity_at'));
    }

    public function test_sai_mat_khau_khong_dang_nhap_va_khong_luu_lai_mat_khau(): void
    {
        $nhanVien = $this->taoNhanVien();
        $this->from('/login')->post('/login', ['email' => $nhanVien->email, 'password' => 'wrong'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNull(session('_old_input.password'));
        $this->get('/login')->assertSee($nhanVien->email);
    }

    public function test_nhan_vien_ngung_hoat_dong_khong_duoc_dang_nhap(): void
    {
        $nhanVien = $this->taoNhanVien(thuocTinh: ['status' => 'INACTIVE']);
        $this->post('/login', ['email' => $nhanVien->email, 'password' => 'Password@123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_nam_lan_sai_se_chan_dang_nhap_den_khi_het_gio_cho(): void
    {
        $nhanVien = $this->taoNhanVien();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $nhanVien->email, 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $nhanVien->email, 'password' => 'Password@123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('quá nhiều', session('errors')->first('email'));

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $nhanVien->email, 'password' => 'Password@123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($nhanVien);
    }

    public function test_doi_email_van_bi_gioi_han_theo_ip(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->post('/login', ['email' => "missing{$i}@example.com", 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => 'another@example.com', 'password' => 'wrong'])
            ->assertStatus(429);
    }

    public function test_dang_xuat_huy_session_va_chan_trang_can_dang_nhap(): void
    {
        $nhanVien = $this->taoNhanVien();
        $this->actingAs($nhanVien)->withSession(['private_note' => 'must disappear'])
            ->post('/logout')->assertRedirect('/login')->assertSessionMissing('private_note');
        $this->assertGuest();
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_tai_khoan_vua_bi_khoa_bi_chan_o_request_tiep_theo(): void
    {
        $nhanVien = $this->taoNhanVien();
        $this->post('/login', ['email' => $nhanVien->email, 'password' => 'Password@123']);
        $nhanVien->update(['status' => 'INACTIVE']);
        // Một request HTTP mới dựng lại guard và đọc tài khoản từ database.
        Auth::forgetGuards();
        $this->get('/profile')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_session_het_han_sau_muoi_lam_phut_khong_hoat_dong(): void
    {
        $this->actingAs($this->taoNhanVien())
            ->withSession(['last_activity_at' => now()->subMinutes(15)->timestamp])
            ->get('/profile')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_request_hop_le_cap_nhat_moc_hoat_dong(): void
    {
        $this->actingAs($this->taoNhanVien())
            ->withSession(['last_activity_at' => now()->subMinutes(14)->timestamp])
            ->get('/profile')->assertOk();
        $this->assertEqualsWithDelta(now()->timestamp, session('last_activity_at'), 1);
    }

    public static function cacVaiTro(): array
    {
        return [
            [VaiTro::NHAN_VIEN, '/employee/dashboard'],
            [VaiTro::HR, '/hr/dashboard'],
            [VaiTro::PAYROLL, '/payroll/dashboard'],
        ];
    }

    #[DataProvider('cacVaiTro')]
    public function test_moi_vai_tro_vao_dung_dashboard_va_ho_so_ban_than(string $vaiTro, string $url): void
    {
        $nhanVien = $this->taoNhanVien($vaiTro);
        $nhanVienKhac = $this->taoNhanVien(thuocTinh: ['full_name' => 'Hồ sơ bí mật của người khác']);
        $this->actingAs($nhanVien)->get('/dashboard')->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee($nhanVien->full_name);
        $this->get('/profile?employee_id='.$nhanVienKhac->id)->assertOk()
            ->assertSee($nhanVien->email)->assertDontSee($nhanVienKhac->full_name);

        foreach (['/employee/dashboard', '/hr/dashboard', '/payroll/dashboard'] as $urlKhac) {
            if ($urlKhac !== $url) {
                $this->get($urlKhac)->assertForbidden();
            }
        }
    }

    public function test_vai_tro_la_khong_duoc_vao_quan_tri(): void
    {
        $this->actingAs($this->taoNhanVien('Unknown'));
        $this->get('/dashboard')->assertForbidden();
        $this->get('/hr/departments')->assertForbidden();
        $this->get('/payroll/dashboard')->assertForbidden();
    }

    public function test_post_dang_nhap_phai_co_csrf(): void
    {
        // Laravel mặc định bỏ CSRF trong test; bật lại để kiểm tra form thực tế.
        $this->app->instance('env', 'local');
        $this->post('/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertStatus(419);
    }

    public function test_seed_lai_giu_mat_khau_va_trang_thai_cu(): void
    {
        $this->seed();
        $nhanVien = NhanVien::where('email', 'employee@example.com')->firstOrFail();
        $nhanVien->update(['password_hash' => Hash::make('ChangedPassword'), 'status' => 'INACTIVE']);
        $this->seed();
        $this->assertDatabaseCount('employees', 3);
        $this->assertTrue(Hash::check('ChangedPassword', $nhanVien->fresh()->password_hash));
        $this->assertSame('INACTIVE', $nhanVien->fresh()->status);
    }
}

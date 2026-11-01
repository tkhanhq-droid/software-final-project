<?php

namespace Tests\Support;

use App\Models\NhanVien;
use App\Models\VaiTro;
use Illuminate\Support\Facades\Hash;

trait TaoNhanVienMau
{
    protected function taoNhanVien(string $vaiTro = VaiTro::NHAN_VIEN, array $thuocTinh = []): NhanVien
    {
        $soThuTu = NhanVien::count() + 1;

        return NhanVien::create(array_merge([
            'employee_code' => 'TEST'.$soThuTu,
            'full_name' => 'Nhân viên thử '.$soThuTu,
            'email' => 'person'.$soThuTu.'@example.com',
            'password_hash' => Hash::make('Password@123'),
            'role_id' => VaiTro::firstOrCreate(['name' => $vaiTro])->id,
            'status' => 'ACTIVE',
        ], $thuocTinh));
    }
}

<?php

namespace Database\Seeders;

use App\Models\NhanVien;
use App\Models\VaiTro;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $vaiTroNhanVien = VaiTro::firstOrCreate([
            'name' => VaiTro::NHAN_VIEN,
        ]);

        $vaiTroHR = VaiTro::firstOrCreate([
            'name' => VaiTro::HR,
        ]);

        $vaiTroPayroll = VaiTro::firstOrCreate([
            'name' => VaiTro::PAYROLL,
        ]);

        // Tài khoản thử chỉ dành cho local/test. Không ghi đè tài khoản đã có.
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        NhanVien::firstOrCreate(
            ['email' => 'employee@example.com'],
            [
                'employee_code' => 'EMP001',
                'full_name' => 'Nhân viên',
                'password_hash' => Hash::make('Password@123'),
                'role_id' => $vaiTroNhanVien->id,
                'position' => 'Employee',
                'hire_date' => now()->toDateString(),
                'base_salary' => 10000000,
                'status' => 'ACTIVE',
            ]
        );

        NhanVien::firstOrCreate(
            ['email' => 'hr@example.com'],
            [
                'employee_code' => 'HR001',
                'full_name' => 'HR',
                'password_hash' => Hash::make('Password@123'),
                'role_id' => $vaiTroHR->id,
                'position' => 'HR Manager',
                'hire_date' => now()->toDateString(),
                'base_salary' => 18000000,
                'status' => 'ACTIVE',
            ]
        );

        NhanVien::firstOrCreate(
            ['email' => 'payroll@example.com'],
            [
                'employee_code' => 'PAY001',
                'full_name' => 'Admin',
                'password_hash' => Hash::make('Password@123'),
                'role_id' => $vaiTroPayroll->id,
                'position' => 'Payroll Administrator',
                'hire_date' => now()->toDateString(),
                'base_salary' => 20000000,
                'status' => 'ACTIVE',
            ]
        );
    }
}

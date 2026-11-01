<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NangCapPhongBanCuTest extends TestCase
{
    public function test_nang_cap_bang_cu_giu_du_lieu_va_tao_ma_khong_trung(): void
    {
        // DB in-memory riêng, mô phỏng trạng thái đã import schema.sql.
        $migrationGoc = require database_path('migrations/2026_09_18_000001_adopt_hr_identity_tables.php');
        $migrationGoc->up();
        DB::table('roles')->insert(['id' => 3, 'name' => 'HR Manager']);
        DB::table('departments')->insert([
            ['id' => 7, 'name' => 'Nhân sự', 'created_at' => '2025-01-01 00:00:00'],
            ['id' => 20, 'name' => 'Nhân sự', 'created_at' => '2025-01-02 00:00:00'],
        ]);
        DB::table('employees')->insert([
            'id' => 9, 'employee_code' => 'OLD009', 'full_name' => 'Nhân viên cũ',
            'email' => 'old@example.com', 'password_hash' => 'existing-hash',
            'department_id' => 7, 'role_id' => 3,
        ]);
        $migrationGoc->up(); // Không tạo lại các bảng đã có.
        $migrationNangCap = require database_path('migrations/2026_09_18_000002_add_management_fields_to_departments.php');
        $migrationNangCap->up();

        $this->assertDatabaseHas('departments', ['id' => 7, 'code' => 'DEP0007', 'name' => 'Nhân sự', 'status' => 'ACTIVE']);
        $this->assertDatabaseHas('departments', ['id' => 20, 'code' => 'DEP0020']);
        $this->assertDatabaseHas('employees', ['id' => 9, 'department_id' => 7, 'password_hash' => 'existing-hash']);
        $this->assertDatabaseCount('departments', 2);
    }
}

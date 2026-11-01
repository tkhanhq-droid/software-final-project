<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // DB đã import schema.sql: giữ nguyên bảng và dữ liệu.
        // DB mới/test: tạo ba bảng cần cho đăng nhập và quản lý phòng ban.
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 50)->unique();
            });
        }

        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 100);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                // Schema gốc dùng INT UNSIGNED nên không đổi thành BIGINT.
                $table->increments('id');
                $table->string('employee_code', 20)->unique();
                $table->string('full_name', 150);
                $table->string('email', 150)->unique();
                $table->string('password_hash');
                $table->unsignedInteger('department_id')->nullable();
                $table->unsignedInteger('role_id');
                $table->string('position', 100)->nullable();
                $table->date('hire_date')->nullable();
                $table->decimal('base_salary', 14, 2)->default(0);
                $table->enum('status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
                $table->timestamps();
                $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
                $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Không biết bảng nào đã được import trước migration nên không xóa bảng.
        throw new RuntimeException('Migration tiếp nhận DB cũ chỉ chạy tiến. Hãy tạo migration điều chỉnh mới.');
    }
};

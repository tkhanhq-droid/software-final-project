<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tương thích các bảng đã import từ schema.sql; không ghi đè dữ liệu cũ.
        if (! Schema::hasTable('timecards')) {
            Schema::create('timecards', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('employee_id');
                $table->date('work_date');
                $table->dateTime('check_in')->nullable();
                $table->dateTime('check_out')->nullable();
                $table->decimal('total_hours', 5, 2)->default(0);
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('employee_id')->references('id')->on('employees')->restrictOnDelete();
                $table->unique(['employee_id', 'work_date']);
            });
        }
        if (! Schema::hasTable('pto_requests')) {
            Schema::create('pto_requests', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('employee_id');
                $table->string('leave_type', 50);
                $table->date('start_date');
                $table->date('end_date');
                $table->text('reason')->nullable();
                $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED'])->default('PENDING');
                $table->unsignedInteger('approved_by')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('employee_id')->references('id')->on('employees')->restrictOnDelete();
                $table->foreign('approved_by')->references('id')->on('employees')->nullOnDelete();
                $table->index(['employee_id', 'start_date', 'end_date']);
            });
        }
        if (! Schema::hasTable('payrolls')) {
            Schema::create('payrolls', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('employee_id');
                $table->unsignedTinyInteger('period_month');
                $table->unsignedSmallInteger('period_year');
                foreach (['gross_salary', 'tax', 'insurance', 'other_deductions', 'net_salary'] as $cot) {
                    $table->decimal($cot, 14, 2)->default(0);
                }
                $table->enum('status', ['DRAFT', 'FINALIZED'])->default('DRAFT');
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('employee_id')->references('id')->on('employees')->restrictOnDelete();
                $table->unique(['employee_id', 'period_month', 'period_year']);
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migration tiếp nhận bảng cũ chỉ chạy tiến; dùng migration điều chỉnh để bảo toàn dữ liệu.');
    }
};

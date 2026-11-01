<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pto_requests', function (Blueprint $table) { $table->text('review_note')->nullable(); });
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('employee_id');
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('entitled_days')->default(12);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['employee_id', 'year']);
            $table->foreign('employee_id')->references('id')->on('employees')->restrictOnDelete();
        });
        Schema::create('pto_request_days', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('request_id');
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('days');
            $table->unique(['request_id', 'year']);
            $table->foreign('request_id')->references('id')->on('pto_requests')->restrictOnDelete();
        });
        // Giữ nguyên trạng thái/người duyệt cũ; ghi số ngày cả đơn lịch sử để không bỏ sót phép đã dùng.
        DB::table('pto_requests')->orderBy('id')->chunkById(100, function ($donNghi) {
            foreach ($donNghi as $don) {
                $cacNam = [];
                for ($ngay = CarbonImmutable::parse($don->start_date); $ngay->lte(CarbonImmutable::parse($don->end_date)); $ngay = $ngay->addDay()) {
                    if ($ngay->isWeekday()) $cacNam[$ngay->year] = ($cacNam[$ngay->year] ?? 0) + 1;
                }
                foreach ($cacNam as $nam => $soNgay) {
                    DB::table('pto_request_days')->insert(['request_id' => $don->id, 'year' => $nam, 'days' => $soNgay]);
                    DB::table('leave_balances')->insertOrIgnore(['employee_id' => $don->employee_id, 'year' => $nam, 'entitled_days' => 12, 'created_at' => now()]);
                }
            }
        });
    }
    public function down(): void
    {
        throw new RuntimeException('Giữ lịch sử duyệt và số dư phép; dùng migration điều chỉnh mới.');
    }
};

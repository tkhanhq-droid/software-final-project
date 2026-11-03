<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payroll_periods', function (Blueprint $t) {
            // NULL giữ công thức cũ cho dữ liệu lịch sử; nâng cấp kỳ mở qua thao tác có nhật ký.
            $t->text('policy_snapshot')->nullable();
        });
        Schema::table('payrolls', function (Blueprint $t) {
            $t->decimal('attendance_bonus', 14, 2)->default(0);
        });
        foreach (['shift_start'=>'08:00', 'break_start'=>'12:00', 'break_end'=>'13:00',
            'shift_end'=>'17:00', 'attendance_bonus'=>'500000'] as $key=>$value) {
            DB::table('system_settings')->insertOrIgnore(compact('key', 'value'));
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Giữ chính sách và lịch sử lương; dùng migration điều chỉnh mới.');
    }
};

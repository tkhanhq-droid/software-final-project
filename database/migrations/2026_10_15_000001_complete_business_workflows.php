<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $t) { $t->string('key')->primary(); $t->text('value'); });
        foreach (['workflow_lock'=>'1', 'company_name'=>'DHKN', 'hours_per_day'=>'8', 'standard_days'=>'26'] as $key=>$value) DB::table('system_settings')->insert(compact('key','value'));
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('actor_id')->nullable(); $t->string('action'); $t->string('subject'); $t->text('detail'); $t->timestamp('created_at')->useCurrent();
            $t->foreign('actor_id')->references('id')->on('employees')->nullOnDelete();
        });
        Schema::create('employee_notifications', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('employee_id'); $t->string('message'); $t->string('url'); $t->timestamp('read_at')->nullable(); $t->timestamp('created_at')->useCurrent();
            $t->foreign('employee_id')->references('id')->on('employees')->restrictOnDelete(); $t->index(['employee_id','read_at']);
        });
        Schema::create('payroll_periods', function (Blueprint $t) {
            $t->id(); $t->unsignedSmallInteger('year'); $t->unsignedTinyInteger('month'); $t->string('status',20)->default('DRAFT');
            $t->unsignedSmallInteger('standard_days')->default(26); $t->decimal('hours_per_day',4,2)->default(8);
            $t->timestamp('calculated_at')->nullable(); $t->timestamp('reviewed_at')->nullable(); $t->timestamp('finalized_at')->nullable();
            $t->unsignedInteger('finalized_by')->nullable(); $t->unique(['year','month']);
            $t->foreign('finalized_by')->references('id')->on('employees')->nullOnDelete();
        });
        Schema::table('payrolls', function (Blueprint $t) {
            $t->unsignedBigInteger('period_id')->nullable(); $t->foreign('period_id')->references('id')->on('payroll_periods')->restrictOnDelete();
            $t->string('employee_name')->nullable(); $t->string('employee_code_snapshot')->nullable();
            $t->decimal('base_salary_snapshot',14,2)->nullable(); $t->decimal('paid_days',6,2)->nullable();
            $t->decimal('earned_salary',14,2)->nullable(); $t->decimal('allowance',14,2)->default(0); $t->decimal('bonus',14,2)->default(0);
            $t->text('calculation_detail')->nullable(); $t->text('adjustment_note')->nullable();
        });
        // Tiếp nhận các kỳ cũ, giữ nguyên toàn bộ số tiền và trạng thái đã phát hành.
        foreach (DB::table('payrolls')->select('period_year','period_month')->distinct()->get() as $ky) {
            $rows=DB::table('payrolls')->where('period_year',$ky->period_year)->where('period_month',$ky->period_month)->get();
            $closed=$rows->contains(fn($r)=>$r->status==='FINALIZED');
            $id=DB::table('payroll_periods')->insertGetId(['year'=>$ky->period_year,'month'=>$ky->period_month,'status'=>$closed?'FINALIZED':'DRAFT']);
            foreach ($rows as $row) {
                $nv=DB::table('employees')->find($row->employee_id);
                DB::table('payrolls')->where('id',$row->id)->update(['period_id'=>$id,'employee_name'=>$nv->full_name,'employee_code_snapshot'=>$nv->employee_code]);
            }
        }
        Schema::table('pto_requests', function (Blueprint $t) {
            $t->string('status',20)->default('PENDING')->change();
            $t->timestamp('cancelled_at')->nullable(); $t->unsignedInteger('cancelled_by')->nullable(); $t->text('cancel_reason')->nullable();
            $t->foreign('cancelled_by')->references('id')->on('employees')->restrictOnDelete();
        });
        Schema::table('timecards', function (Blueprint $t) { $t->text('correction_note')->nullable(); $t->unsignedInteger('corrected_by')->nullable(); $t->timestamp('corrected_at')->nullable(); });
        Schema::table('employees', function (Blueprint $t) { $t->unsignedInteger('auth_version')->default(1); });
    }
    public function down(): void { throw new RuntimeException('Giữ lịch sử nghiệp vụ; dùng migration điều chỉnh mới.'); }
};

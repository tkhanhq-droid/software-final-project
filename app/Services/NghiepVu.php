<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NghiepVu
{
    // Một khóa chung cho thao tác công/phép/lương: tránh chốt lương đồng thời sửa nguồn.
    public static function transaction(callable $callback, int $attempts=3): mixed
    {
        return DB::transaction(function () use ($callback) {
            DB::table('system_settings')->where('key','workflow_lock')->lockForUpdate()->first();
            return $callback();
        }, $attempts);
    }
    public static function check(bool $condition, string $message): void
    {
        if (!$condition) throw ValidationException::withMessages(['operation'=>$message]);
    }
    public static function setting(string $key): string { return (string) DB::table('system_settings')->where('key',$key)->value('value'); }
    public static function log(?int $actor, string $action, string $subject, array $detail=[]): void
    {
        DB::table('activity_logs')->insert(['actor_id'=>$actor,'action'=>$action,'subject'=>$subject,'detail'=>json_encode($detail,JSON_UNESCAPED_UNICODE),'created_at'=>now()]);
    }
    public static function notify(int $employee, string $message, string $url): void
    {
        DB::table('employee_notifications')->insert(['employee_id'=>$employee,'message'=>$message,'url'=>$url,'created_at'=>now()]);
    }
    public static function unlocked(string $start, ?string $end=null): void
    {
        $from=substr($start,0,7); $to=substr($end??$start,0,7);
        foreach(DB::table('payroll_periods')->where('status','FINALIZED')->get() as $p) {
            $month=sprintf('%04d-%02d',$p->year,$p->month);
            self::check($month<$from || $month>$to, "Kỳ lương $month đã chốt, không thể thay đổi công/phép của kỳ này.");
        }
    }
    public static function invalidate(string $start, ?string $end=null): void
    {
        foreach(DB::table('payroll_periods')->whereIn('status',['CALCULATED','REVIEWED'])->get() as $p) {
            $month=sprintf('%04d-%02d',$p->year,$p->month);
            if($month>=substr($start,0,7) && $month<=substr($end??$start,0,7)) DB::table('payroll_periods')->where('id',$p->id)->update(['status'=>'DRAFT','reviewed_at'=>null]);
        }
    }
}

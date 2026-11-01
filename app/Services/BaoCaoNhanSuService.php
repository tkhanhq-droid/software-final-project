<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BaoCaoNhanSuService
{
    public function danhSach(string $month, array $filters): Collection
    {
        $start = $month.'-01';
        $nextMonth = \Carbon\CarbonImmutable::parse($start)->addMonth()->toDateString();
        // Tổng hợp trước khi nối để không nhân số giờ theo số đơn nghỉ.
        $cong = DB::table('timecards')->select('employee_id')
            ->selectRaw('SUM(total_hours) as hours')
            ->where('work_date', '>=', $start)->where('work_date', '<', $nextMonth)->groupBy('employee_id');
        $phep = DB::table('pto_requests')->select('employee_id')
            ->selectRaw('COUNT(*) as pending')
            ->where('status', 'PENDING')->where('start_date', '<', $nextMonth)
            ->where('end_date', '>=', $start)->groupBy('employee_id');
        $query = DB::table('employees as e')
            ->leftJoin('departments as d', 'd.id', '=', 'e.department_id')
            ->leftJoinSub($cong, 'cong', 'cong.employee_id', '=', 'e.id')
            ->leftJoinSub($phep, 'phep', 'phep.employee_id', '=', 'e.id')
            ->select('e.employee_code', 'e.full_name')
            ->selectRaw("COALESCE(d.name, 'Chưa phân phòng') as department")
            ->selectRaw('COALESCE(cong.hours, 0) as hours, COALESCE(phep.pending, 0) as pending');
        if (!empty($filters['department_id'])) $query->where('e.department_id', $filters['department_id']);
        if (!empty($filters['status'])) $query->where('e.status', $filters['status']);
        if (!empty($filters['pending_only'])) $query->where('phep.pending', '>', 0);
        // Một truy vấn tổng hợp thay vì thêm hai truy vấn cho mỗi nhân viên.
        return $query->orderBy('e.employee_code')->get()->map(fn ($row) => [
            'employee_code'=>$row->employee_code, 'full_name'=>$row->full_name,
            'department'=>$row->department, 'hours'=>$row->hours, 'pending'=>(int)$row->pending,
        ]);
    }
}

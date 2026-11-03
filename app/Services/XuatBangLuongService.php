<?php

namespace App\Services;

use App\Models\BangLuong;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class XuatBangLuongService
{
    public function taiCsv(int $id): StreamedResponse
    {
        $ky = DB::table('payroll_periods')->where('id', $id)->firstOrFail();
        NghiepVu::check($ky->status === 'FINALIZED', 'Chỉ xuất bảng lương sau khi kỳ đã chốt.');
        // Lấy toàn bộ kỳ, không tái sử dụng danh sách đã phân trang trên màn hình.
        $rows = BangLuong::where('period_id', $id)->orderBy('employee_id')->get();
        NghiepVu::check($rows->isNotEmpty(), 'Kỳ chưa có dữ liệu để xuất.');
        NghiepVu::check($rows->every(fn ($row) => $row->status === 'FINALIZED'), 'Kỳ còn phiếu chưa chốt. Hãy kiểm tra dữ liệu trước khi xuất.');
        $thang = sprintf('%04d-%02d', $ky->year, $ky->month);

        return response()->streamDownload(function () use ($rows, $thang) {
            $f = fopen('php://output', 'w');
            try {
                // BOM giúp phần mềm bảng tính nhận tiếng Việt UTF-8.
                fwrite($f, "\xEF\xBB\xBF");
                fputcsv($f, ['Kỳ lương', 'Mã NV', 'Họ tên', 'Ngày công', 'Lương cơ bản', 'Lương theo công', 'Phụ cấp', 'Thưởng khác', 'Tổng thu nhập', 'Thuế', 'Bảo hiểm', 'Khấu trừ khác', 'Thực nhận', 'Thưởng chuyên cần', 'Phép năm hưởng lương (ngày)', 'Nghỉ không lương (ngày)', 'Nghỉ ốm (ngày)', 'Vắng chưa có phép được duyệt (ngày)', 'Thiếu giờ đi làm (giờ)'], ',', '"', '');
                foreach ($rows as $row) {
                    // Không lấy tên/lương cơ bản hiện tại: hồ sơ có thể đổi sau khi chốt.
                    $values = [$thang, $row->employee_code_snapshot ?? '', $row->employee_name ?? '',
                        $row->paid_days, $row->base_salary_snapshot, $row->earned_salary,
                        $row->allowance, $row->bonus, $row->gross_salary,
                        $row->tax, $row->insurance, $row->other_deductions, $row->net_salary, $row->attendance_bonus ?? 0];
                    $detail=json_decode($row->calculation_detail??'{}',true);
                    foreach(['annual_leave_days','unpaid_leave_days','sick_leave_days','unapproved_absence_days','short_hours'] as $key) $values[]=$detail['summary'][$key]??'';
                    fputcsv($f, array_map([$this, 'oAnToan'], $values), ',', '"', '');
                }
            } finally {
                fclose($f);
            }
        }, 'bang-luong-'.$thang.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function oAnToan(mixed $value): string
    {
        $text = (string) ($value ?? '');
        // Dữ liệu nhập tay phải là văn bản, không trở thành công thức khi mở CSV.
        return preg_match('/^(?:[\t\r\n]|\s*[=+@-])/u', $text) ? "'".$text : $text;
    }
}

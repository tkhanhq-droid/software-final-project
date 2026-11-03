<?php

namespace Database\Seeders;

use App\Models\{BangLuong, ChamCong, DonNghiPhep, NhanVien, PhongBan, VaiTro};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TuanHaiSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) return;
        $this->call(DatabaseSeeder::class);
        $phongBan = [];
        foreach (['HR' => 'Nhân sự', 'TECH' => 'Kỹ thuật & Sản phẩm', 'FIN' => 'Kế toán', 'SALES' => 'Kinh doanh'] as $ma => $ten) {
            $phongBan[] = PhongBan::firstOrCreate(['code' => $ma], ['name' => $ten, 'status' => 'ACTIVE']);
        }
        $vaiTro = VaiTro::where('name', VaiTro::NHAN_VIEN)->firstOrFail();
        foreach (['Trần Thị Linh', 'Phạm Thu Hoài', 'Lê Quang Vinh', 'Đỗ Ngọc Mai', 'Vũ Thành Nam', 'Bùi Anh Tuấn'] as $i => $ten) {
            NhanVien::firstOrCreate(['email' => 'demo'.($i + 1).'@example.com'], [
                'employee_code' => 'DEMO'.str_pad($i + 1, 3, '0', STR_PAD_LEFT), 'full_name' => $ten,
                'password_hash' => Hash::make('Password@123'), 'role_id' => $vaiTro->id,
                'department_id' => $phongBan[$i % 4]->id, 'position' => ['Chuyên viên nhân sự', 'Lập trình viên', 'Kế toán viên', 'Chuyên viên kinh doanh'][$i % 4],
                'hire_date' => '2025-03-15', 'base_salary' => 12000000 + $i * 1000000, 'status' => 'ACTIVE',
            ]);
        }
        // Chỉ thêm dữ liệu nghiệp vụ cho tài khoản demo, không đụng tài khoản khác.
        $demo = NhanVien::whereIn('email', ['employee@example.com', 'hr@example.com', 'payroll@example.com', 'demo1@example.com', 'demo2@example.com', 'demo3@example.com', 'demo4@example.com', 'demo5@example.com', 'demo6@example.com'])->get();
        foreach ($demo as $nv) {
            // Chỉ tạo công cho ngày đã qua và không trước ngày vào làm.
            for ($i = 1; $i <= 12; $i++) {
                $ngay = now()->subDays($i);
                if ($ngay->isWeekend() || ($nv->hire_date && $ngay->toDateString() < $nv->hire_date->toDateString())) continue;
                ChamCong::firstOrCreate(['employee_id' => $nv->id, 'work_date' => $ngay->toDateString()], [
                    'check_in' => $ngay->copy()->setTime(8, 0), 'check_out' => $ngay->copy()->setTime(17, 0), 'total_hours' => 8,
                ]);
            }
            foreach ([1, 2, 3] as $i) {
                $ky = now()->subMonthsNoOverflow($i);
                $thuNhap = (int) $nv->base_salary;
                BangLuong::firstOrCreate(['employee_id' => $nv->id, 'period_month' => $ky->month, 'period_year' => $ky->year], [
                    'gross_salary' => $thuNhap, 'tax' => 200000, 'insurance' => 1000000, 'other_deductions' => 0,
                    'net_salary' => max(0, $thuNhap - 1200000), 'status' => 'FINALIZED',
                ]);
            }
            foreach (['PENDING', 'APPROVED', 'REJECTED'] as $i => $status) {
                $ngay = now()->addDays(7 + $i * 3)->toDateString();
                DonNghiPhep::firstOrCreate(['employee_id' => $nv->id, 'start_date' => $ngay, 'end_date' => $ngay], [
                    'leave_type' => ['ANNUAL', 'SICK', 'UNPAID'][$i], 'reason' => ['Giải quyết công việc gia đình', 'Nghỉ theo lịch khám sức khỏe', 'Công việc cá nhân'][$i], 'status' => $status,
                ]);
            }
        }
        // Bổ sung phân bổ cho demo mới và giữ nguyên trạng thái/người xử lý đã có.
        foreach (DonNghiPhep::whereIn('employee_id', $demo->pluck('id'))->get() as $don) {
            app(\App\Services\NghiPhepService::class)->luuSoNgay($don);
        }
        // Khi cài mới, migration chạy trước seed: gắn các phiếu demo vào kỳ lịch sử.
        foreach (BangLuong::whereNull('period_id')->with('nhanVien')->get() as $row) {
            $db=\Illuminate\Support\Facades\DB::class;
            $period=$db::table('payroll_periods')->where('year',$row->period_year)->where('month',$row->period_month)->first();
            if(!$period) {
                $id=$db::table('payroll_periods')->insertGetId(['year'=>$row->period_year,'month'=>$row->period_month,'status'=>'FINALIZED','standard_days'=>26,'hours_per_day'=>8]);
            } else $id=$period->id;
            $row->update(['period_id'=>$id,'employee_name'=>$row->nhanVien->full_name,'employee_code_snapshot'=>$row->nhanVien->employee_code]);
        }
    }
}

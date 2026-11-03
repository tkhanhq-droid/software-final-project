<?php

use App\Http\Controllers\Auth\DangNhapController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PhongBanController;
use App\Http\Controllers\NhanVienController;
use App\Http\Controllers\CongNhanVienController;
use App\Http\Controllers\QuanTriController;
use App\Models\VaiTro;
use App\Http\Controllers\{NghiepVuController,LuongController,HeThongController};
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [DangNhapController::class, 'create'])
        ->name('login');

    Route::post('/login', [DangNhapController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

// Đăng xuất vẫn hoạt động khi phiên bị khóa/hết hạn.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [DangNhapController::class, 'destroy'])
        ->name('logout');
});

Route::middleware(['auth', 'employee.active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'dieuHuong'])->name('dashboard');
    // HR và Payroll cũng có hồ sơ cá nhân, không giới hạn trang này cho role Employee.
    Route::get('/profile', [DashboardController::class, 'hoSo'])->name('profile');
    Route::put('/profile/password',[NghiepVuController::class,'matKhau'])->middleware('throttle:6,1')->name('profile.password');
    Route::get('/admin', function () {
        abort_unless(auth()->user()->coVaiTro(VaiTro::HR, VaiTro::PAYROLL), 403);
        return to_route('dashboard');
    })->name('admin');
    Route::prefix('my')->name('portal.')->middleware('role:'.implode(',', [VaiTro::NHAN_VIEN, VaiTro::HR, VaiTro::PAYROLL]))->group(function () {
        Route::get('attendance', [CongNhanVienController::class, 'chamCong'])->name('attendance');
        Route::post('attendance/in',[NghiepVuController::class,'chamVao'])->name('attendance.in');
        Route::post('attendance/out',[NghiepVuController::class,'chamRa'])->name('attendance.out');
        Route::get('notifications',[NghiepVuController::class,'thongBao'])->name('notifications');
        Route::post('notifications/{id}/read',[NghiepVuController::class,'docThongBao'])->whereNumber('id')->name('notifications.read');
        Route::get('leave', [CongNhanVienController::class, 'nghiPhep'])->name('leave.index');
        Route::get('leave/create', [CongNhanVienController::class, 'taoDon'])->name('leave.create');
        Route::post('leave', [CongNhanVienController::class, 'luuDon'])->name('leave.store');
        Route::post('leave/{don}/cancel',[NghiepVuController::class,'huyDon'])->whereNumber('don')->name('leave.cancel');
        Route::get('payslips', [CongNhanVienController::class, 'phieuLuong'])->name('payslips.index');
        Route::get('payslips/{bangLuong}', [CongNhanVienController::class, 'chiTietLuong'])->whereNumber('bangLuong')->name('payslips.show');
    });

    Route::prefix('employee')->name('employee.')->middleware('role:'.VaiTro::NHAN_VIEN)->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'nhanVien'])->name('dashboard');
    });

    Route::prefix('hr')->name('hr.')->middleware('role:'.VaiTro::HR)->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'hr'])->name('dashboard');
        Route::resource('employees', NhanVienController::class)->parameters(['employees' => 'nhanVien'])->except('destroy');
        Route::get('/attendance', [QuanTriController::class, 'chamCong'])->name('attendance');
        Route::get('/attendance/edit',[NghiepVuController::class,'formCong'])->name('attendance.edit');
        Route::post('/attendance',[NghiepVuController::class,'luuCong'])->name('attendance.store');
        Route::get('/reports',[NghiepVuController::class,'baoCao'])->name('reports');
        Route::get('/leave', [QuanTriController::class, 'nghiPhep'])->name('leave');
        Route::get('/leave/{don}', [QuanTriController::class, 'chiTietDon'])->whereNumber('don')->name('leave.show');
        Route::put('/leave/{don}', [QuanTriController::class, 'xuLyDon'])->whereNumber('don')->name('leave.review');
        Route::post('/leave/{don}/cancel',[NghiepVuController::class,'huyDon'])->whereNumber('don')->name('leave.cancel');
        // URL giữ nguyên; tham số Việt hóa phải khớp $phongBan trong controller.
        Route::resource('departments', PhongBanController::class)
            ->parameters(['departments' => 'phongBan']);
    });

    Route::prefix('payroll')->name('payroll.')->middleware('role:'.VaiTro::PAYROLL)->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'payroll'])->name('dashboard');
        Route::get('/payrolls', [LuongController::class, 'index'])->name('payrolls');
        Route::post('/periods',[LuongController::class,'tao'])->name('periods.store');
        Route::get('/periods/{id}/export',[LuongController::class,'xuat'])->whereNumber('id')->name('periods.export');
        Route::post('/periods/{id}/calculate',[LuongController::class,'tinh'])->whereNumber('id')->name('periods.calculate');
        Route::post('/periods/{id}/policy',[LuongController::class,'chinhSach'])->whereNumber('id')->name('periods.policy');
        Route::post('/periods/{id}/review',[LuongController::class,'duyet'])->whereNumber('id')->name('periods.review');
        Route::post('/periods/{id}/finalize',[LuongController::class,'chot'])->whereNumber('id')->name('periods.finalize');
        Route::get('/payrolls/{bangLuong}',[LuongController::class,'chiTiet'])->whereNumber('bangLuong')->name('payrolls.show');
        Route::put('/payrolls/{bangLuong}',[LuongController::class,'sua'])->whereNumber('bangLuong')->name('payrolls.update');
        Route::get('/accounts', [QuanTriController::class, 'taiKhoan'])->name('accounts');
        Route::get('/accounts/{nhanVien}/edit',[HeThongController::class,'suaTaiKhoan'])->whereNumber('nhanVien')->name('accounts.edit');
        Route::put('/accounts/{nhanVien}',[HeThongController::class,'luuTaiKhoan'])->whereNumber('nhanVien')->name('accounts.update');
        Route::get('/permissions', [QuanTriController::class, 'phanQuyen'])->name('permissions');
        Route::get('/settings', [HeThongController::class, 'cauHinh'])->name('settings');
        Route::put('/settings',[HeThongController::class,'luuCauHinh'])->name('settings.update');
        Route::get('/logs',[HeThongController::class,'nhatKy'])->name('logs');
    });
});

Route::get('/', function () {
    return to_route(auth()->check() ? 'dashboard' : 'login');
});

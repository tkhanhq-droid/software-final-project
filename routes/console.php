<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('hr:don-nghi {--email= : Chỉ xem một nhân viên} {--year= : Năm xem số dư}', function () {
    $this->info('Kết nối: '.config('database.default'));
    if (config('database.default') === 'sqlite') $this->line('File: '.config('database.connections.sqlite.database'));
    else $this->line('Database: '.\Illuminate\Support\Facades\DB::connection()->getDatabaseName());
    $nam = $this->option('year') ?: now()->year;
    if (! ctype_digit((string) $nam) || $nam < 2000 || $nam > 2100) { $this->error('Năm phải từ 2000 đến 2100.'); return 1; }
    $nhanVien = \App\Models\NhanVien::when($this->option('email'), fn ($q) => $q->where('email', $this->option('email')))->get();
    $don = \App\Models\DonNghiPhep::with('nhanVien', 'nguoiXuLy', 'soNgayTheoNam')->whereIn('employee_id', $nhanVien->pluck('id'))->orderByDesc('id')->limit(30)->get();
    $this->table(['ID', 'Nhân viên', 'Loại', 'Từ', 'Đến', 'Ngày', 'Trạng thái', 'Người xử lý', 'Thời điểm', 'Ghi chú'],
        $don->map(fn ($d) => [$d->id, $d->nhanVien->email, $d->leave_type, $d->start_date->toDateString(), $d->end_date->toDateString(),
            $d->soNgayTheoNam->sum('days'), $d->status, $d->nguoiXuLy?->email ?? '—', $d->approved_at?->format('d/m/Y H:i') ?? '—', $d->review_note ?? '—'])->toArray());
    $service = app(\App\Services\NghiPhepService::class);
    $this->table(['Nhân viên', 'Năm', 'Được cấp', 'Đã duyệt', 'Đang chờ', 'Còn lại'], $nhanVien->map(function ($nv) use ($service, $nam) {
        $soDu = $service->soDu($nv->id, (int) $nam);
        return [$nv->email, $nam, $soDu['duocCap'], $soDu['daDung'], $soDu['dangCho'], $soDu['conLai']];
    })->toArray());
})->purpose('Xem vị trí CSDL, 30 đơn mới nhất và số dư phép; chỉ đọc dữ liệu');

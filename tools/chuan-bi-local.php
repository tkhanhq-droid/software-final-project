<?php

// Chỉ tự khởi tạo khi chưa có .env, tránh thay cấu hình/dữ liệu đang sử dụng.
$root = dirname(__DIR__);
if (file_exists($root.'/.env')) {
    echo "Đã có .env. Giữ nguyên cấu hình và dữ liệu. Xem README.md để chạy/nâng cấp.\n";
    exit(0);
}
if (! file_exists($root.'/vendor/autoload.php')) {
    fwrite(STDERR, "Hãy chạy composer install trước.\n"); exit(1);
}
copy($root.'/.env.example', $root.'/.env');
$databaseMoi = ! file_exists($root.'/database/database.sqlite');
if ($databaseMoi) touch($root.'/database/database.sqlite');
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Artisan::call('key:generate');
if ($databaseMoi) {
    Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => Database\Seeders\TuanHaiSeeder::class, '--force' => true]);
    echo "Đã tạo SQLite và dữ liệu demo. Chạy php artisan serve rồi mở http://127.0.0.1:8000\n";
} else {
    echo "Đã tạo .env; giữ nguyên SQLite có sẵn. Đối chiếu migration trước khi nâng cấp.\n";
}

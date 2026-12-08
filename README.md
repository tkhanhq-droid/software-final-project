# Employee Payroll Management — Phần mềm quản lý nhân sự và tiền lương

## Tính năng hiện có

- Nhân viên: đăng nhập/đổi mật khẩu, chấm công, gửi/hủy nghỉ phép, xem thông báo và phiếu lương đã chốt.
- HR: quản lý nhân viên và phòng ban, điều chỉnh chấm công, duyệt/hủy đơn nghỉ, xem và xuất báo cáo.
- Payroll/Admin: tạo kỳ lương, tính từ chấm công/nghỉ phép, kiểm tra/chốt kỳ, cập nhật khoản phụ cấp và khấu trừ, xuất CSV; quản lý tài khoản, phân quyền, cấu hình và nhật ký.
- Bảo vệ: Laravel CSRF, mật khẩu băm, middleware theo role, tài khoản hoạt động, rate limit đăng nhập, hết hạn phiên, chính sách trên phòng ban, nhật ký nghiệp vụ, giới hạn xuất dữ liệu.

## Chạy nhanh (PHP đầy đủ extension + Composer)

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
# Với SQLite: tạo file trống trước khi migrate; với MySQL: cấu hình DB_... trong .env
php artisan migrate
php artisan db:seed --class=TuanHaiSeeder
php artisan serve
```

Để **khởi tạo SQLite tự động trên máy mới**, khi chưa có `.env` có thể thay bước tạo `.env`/migrate/seed bằng:

```powershell
composer install
php tools/chuan-bi-local.php
php artisan serve
```

**Lưu ý:** Không chạy `migrate:fresh` trên database có dữ liệu. Không import `schema.sql` cũ; chỉ dùng `database/migrations`. Các tài khoản demo được tạo trong môi trường `local/testing` và phải thay mật khẩu khi dùng ngoài máy học tập.

## Kiểm thử

```powershell
php artisan route:list --except-vendor
php artisan test
```

**Kiểm chứng ngày 03/11/2026 trên PHP 8.2/XAMPP:** toàn bộ 85 kiểm thử đạt (763 assertions), dùng SQLite trong bộ nhớ. Đã kiểm tra HTTP các trang cấu hình, bảng lương, chi tiết tính công và kỳ lịch sử. Kiểm thử bao gồm đủ công, các loại phép, thiếu giờ, làm tròn, chuyên cần, chính sách theo kỳ, xuất CSV và phân quyền.

## Những gì không đưa vào bản ZIP

Không bao gồm `.env` thật, dữ liệu/backup SQLite, `vendor/`, `node_modules/`, `.git/`, file log, cache, ảnh/PDF nộp bài tuần cũ, mã phát hành website tĩnh và các file tạo báo cáo một lần. **Chạy `composer install` để tải thư viện được khóa phiên bản trong `composer.lock`.**

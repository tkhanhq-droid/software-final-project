# 01 — Hướng dẫn cài đặt và chạy phần mềm

## Yêu cầu

- Windows + XAMPP hoặc PHP CLI từ 8.2 trở lên; `php -v` để xác nhận.
- PHP cần các extension: `bcmath`, `ctype`, `fileinfo`, `filter`, `iconv`, `mbstring`, `openssl`, `pdo_mysql` cho MySQL, `pdo_sqlite` và `sqlite3` cho SQLite/test, `dom`, `xml`, `xmlwriter`, `tokenizer`.
- Composer cài sẵn (`composer --version`), VS Code để chỉnh sửa mã nguồn.
- **Không cần Node.js/npm/Vite**: CSS/JS sử dụng trực tiếp trong thư mục `public/`.

## A. Chạy nhanh với SQLite (chỉ demo)

1. Giải nén ZIP, mở thư mục có `artisan` và `composer.json` trong VS Code.
2. Tại Terminal của thư mục này:

```powershell
composer install
php tools/chuan-bi-local.php
php artisan serve
```

3. Mở `http://127.0.0.1:8000`. Script chỉ chạy khởi tạo khi **chưa có `.env`**, tạo `.env`, `APP_KEY`, SQLite, migration và tài khoản mẫu.

## B. Chạy với XAMPP MySQL (thích hợp demo kết môn)

1. Bật **MySQL** trong XAMPP; mở phpMyAdmin, tạo cơ sở dữ liệu rỗng tên `employee_payroll_management` (utf8mb4).
2. Mở terminal trong thư mục có `artisan`:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

3. Sửa file `.env`:

```dotenv
APP_NAME="Employee Payroll Management"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=employee_payroll_management
DB_USERNAME=root
DB_PASSWORD=
```

4. Hoàn tất:

```powershell
php artisan config:clear
php artisan migrate
php artisan db:seed --class=TuanHaiSeeder
php artisan serve
```

5. Truy cập `http://127.0.0.1:8000`.

Nếu dùng CMD thay PowerShell: `copy .env.example .env`. Nếu lệnh `php` không nhận, sử dụng đầy đủ đường dẫn PHP của XAMPP (ví dụ `F:\LTW\php\php.exe` hoặc `C:\xampp\php\php.exe`) khi chạy các lệnh `php ...`.

## Tài khoản demo (chỉ trên môi trường local/testing)

| Vai trò | Email | Mật khẩu khi seed mới |
|---|---|---|
| Employee | `employee@example.com` | `Password@123` |
| HR | `hr@example.com` | `Password@123` |
| Payroll/Admin | `payroll@example.com` | `Password@123` |

## Chạy kiểm tra

```powershell
php artisan route:list --except-vendor
php artisan test
```

Các test dùng SQLite in-memory qua `phpunit.xml`; không động vào MySQL thật. Bật `pdo_sqlite`, `sqlite3`, `mbstring`, `dom`, `xmlwriter` trong `php.ini` trước khi test.

## Nếu đã có MySQL và dữ liệu cũ

**Sao lưu DB** trước, kiểm tra `.env`, chỉ dùng `php artisan migrate` để nâng cấp, không chạy `migrate:fresh`, `db:wipe`, `db:seed` tùy tiện. Bản ZIP này **không chứa database và file `.env` cũ**, do đó dữ liệu thực tế vẫn ở máy/source gốc của nhóm.

## Nếu đưa lên máy chủ thật

Đổi `APP_ENV=production`, `APP_DEBUG=false`, cấu hình HTTPS, session cookie an toàn, DB có phân quyền tối thiểu, tài khoản mạnh và sao lưu tự động; rà soát kiểm thử trước khi public. Không dùng tài khoản demo hoặc publish `.env` và `/storage`.

# 04 — Database và Security hiện có

## Nguồn cấu trúc dữ liệu chuẩn

`database/migrations/` chứa 8 migration, chạy theo thứ tự, là schema thực tế dùng để cài đặt. **Không chạy `database/schema.sql` của bản thiết kế sơ bộ.**

| Bảng | Mục đích |
|---|---|
| `roles` | Role Employee / HR Manager / Payroll/Admin |
| `departments` | Phòng ban |
| `employees` | Tài khoản và hồ sơ, mật khẩu `password_hash`, role/department, trạng thái |
| `timecards` | Chấm công theo nhân viên/ngày, sửa công |
| `pto_requests` | Đơn nghỉ, người duyệt, kết quả xử lý/hủy |
| `leave_balances` | Hạn mức phép theo năm |
| `pto_request_days` | Số ngày nghỉ theo từng năm của đơn |
| `payroll_periods` | Kỳ lương/tháng, trạng thái tính/duyệt/chốt |
| `payrolls` | Lương, khoản phụ cấp/khấu trừ và bản ghi khi chốt |
| `employee_notifications` | Thông báo đến người dùng và trạng thái đã đọc |
| `activity_logs` | Nhật ký thao tác nghiệp vụ |
| `system_settings` | Cấu hình áp dụng cho kỳ lương |
| `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`... | Một số bảng Laravel mặc định có thể được migration tạo ra; hệ thống xác thực hiện dùng `employees`, không dùng `users` |

Lưu ý schema và các câu lệnh nâng cấp có nhánh hỗ trợ dữ liệu MySQL cũ. Kiểm tra kỹ migration khi nâng cấp DB được import từ bản trước vì một số migration được thiết kế chỉ chạy tiến, `down()` cố ý không xóa dữ liệu.

## Kiểm soát an toàn đã thấy trong source

- `app/Http/Requests/Auth/DangNhapRequest.php`: kiểm tra email/mật khẩu, giới hạn số lần đăng nhập sai theo email + IP.
- `Auth/DangNhapController.php`: đổi session ID sau đăng nhập và hủy session/logout.
- `app/Http/Middleware/KiemTraNhanVienHoatDong.php`: khóa tài khoản không hoạt động, phiên rỗi hoặc quyền đã thay đổi.
- `app/Http/Middleware/KiemTraVaiTro.php` cùng `routes/web.php`: phân quyền ba nhóm người dùng theo URL và HTTP method.
- `app/Policies/PhongBanPolicy.php`: policy cho phòng ban.
- `app/Services/NghiepVu.php`: transaction, audit log, bảo vệ kỳ lương đã chốt khỏi bị sửa nguồn công/phép.
- `app/Services/XuatBangLuongService.php`: hạn chế export trước khi chốt, xử lý ký tự có thể được Excel diễn giải thành công thức.
- Laravel Blade + CSRF + validate form ở nhiều endpoint.

## Điểm cần kiểm thử bổ sung

1. User Employee thử truy cập URL `hr/` và `payroll/`; HR thử URL `payroll/`.
2. Người dùng A thử xem phiếu lương, đọc notification và sửa đơn của B.
3. Sau khi admin đổi mật khẩu/khóa tài khoản, phiên trước bị từ chối.
4. Chốt lương rồi thử chỉnh công/phép/kỳ lương cũ.
5. CSV có tên bắt đầu bằng ký tự `=`, `+`, `-`, `@`.
6. Kiểm tra log không chứa plaintext password hay dữ liệu nhạy cảm không cần thiết.
7. Deploy phải dùng HTTPS, DB account hạn chế quyền, APP_DEBUG=false, không công khai `.env`, log và backup.

Đây là checklist thiết kế và phân tích mã nguồn, **không phải kết quả penetration test**.

# 03 — Đánh giá phần đã làm và việc còn lại

## Mức độ thực hiện (dựa trên hiện diện code, không phải % được giảng viên duyệt)

### Frontend

**Đã có:** 33 file Blade phục vụ đăng nhập, dashboard theo vai trò, hồ sơ cá nhân, danh sách/chỉnh nhân viên và phòng ban, chấm công, nghỉ phép, phiếu lương, báo cáo, phân quyền, nhật ký và cấu hình; CSS/JS trực tiếp trong `public/`. Có xử lý hiển thị trạng thái và phân trang ở nhiều trang.

**Còn làm:** demo giao diện trên Chrome/Edge với các vai trò; kiểm tra responsive, form/validation, thông báo và đường dẫn thực trên máy nhóm; cải thiện UX và kiểm tra tính dễ sử dụng, accessibility. Không thể xác nhận mọi trang đã chạy ổn chỉ từ file ZIP.

### Backend

**Đã có:** đăng nhập/đăng xuất; quản lý phòng ban, nhân viên; chấm công; xin/duyệt/hủy nghỉ phép; số dư ngày nghỉ; tạo, tính, duyệt, chốt kỳ lương; điều chỉnh phụ cấp/thưởng/thuế/bảo hiểm/khấu trừ; phát hành phiếu; xuất CSV, báo cáo; quản lý tài khoản, vai trò, cấu hình, nhật ký; 6 service tách biệt. Tồn tại nhiều test cho quyền truy cập và quy trình.

**Còn làm:** chạy kiểm thử thật trên môi trường hoàn chỉnh và sửa lỗi phát hiện; kiểm thử liên thông từ frontend đến DB (E2E); xử lý ngoại lệ, định dạng tiền và xuất báo cáo; bổ sung quy tắc tính lương thật của đề tài (lịch công, ngày lễ, tăng ca, thuế, bảo hiểm nếu được yêu cầu). Các công thức hiện tại vẫn là demo.

### Database

**Đã có:** 8 migration theo tiến độ; các bảng nhân viên, vai trò, phòng ban, chấm công, nghỉ, số dư phép, kỳ lương, bảng lương, thông báo, nhật ký và cấu hình; khóa ngoại và unique ở nhiều bảng; seed dữ liệu local. Có MySQL/SQLite config theo Laravel.

**Còn làm:** chạy `php artisan migrate` trên MySQL **mới** và test migration với DB cũ có backup; kiểm tra unique/foreign key/độ chính xác số tiền; cập nhật ERD và data dictionary cho schema hiện hành; kiểm tra dữ liệu demo khi chuyển sang sản phẩm thật.

### Security

**Đã có trong code:** hash mật khẩu, đăng nhập hạn chế lần thử, session regenerate, middleware auth/status/role, kiểm soát đổi quyền/reset mật khẩu, các form có validate, CSRF Laravel, Policy trên phòng ban, giới hạn thao tác trên dữ liệu người khác, đóng băng kỳ lương đã chốt, audit log và chống formula injection ở CSV.

**Còn làm:** kiểm thử bảo mật với cả ba vai trò; rà soát toàn bộ IDOR/authorization, dữ liệu xuất CSV và kiểm thử tải; HTTPS, `APP_DEBUG=false`, quản lý secret/backup, bổ sung chính sách quyền chi tiết cho mọi nghiệp vụ và 2FA nếu muốn dùng thật. Không xem đây là phần mềm bảo mật hoàn chỉnh cho môi trường production.

## Đề xuất ưu tiên để nộp môn Công nghệ phần mềm

1. **Ưu tiên 1:** cài mới, migrate, seed, đăng nhập 3 vai trò; kiểm tra thao tác xuyên suốt nhân viên → HR → payroll → nhân viên thấy phiếu lương.
2. **Ưu tiên 2:** chạy `php artisan test`, chụp kết quả và coverage (nếu có); sửa test lỗi rồi đo lại. 74 hàm test được phát hiện trong source gốc, **chưa xác minh Pass**.
3. **Ưu tiên 3:** vẽ sơ đồ Use Case / Class / Sequence / Activity / ERD dựa trên code thật; đối chiếu SRS và bảng traceability.
4. **Ưu tiên 4:** kiểm thử phân quyền, nhập sai dữ liệu, chốt lương, truy cập phiếu lương người khác, backup/restore DB; lưu screenshot làm bằng chứng.
5. **Ưu tiên 5:** nếu giảng viên yêu cầu tính năng nâng cao, bổ sung PayrollPolicy, chuẩn hóa phép tính thuế/bảo hiểm/OT, xuất PDF phiếu lương, thông báo email, triển khai HTTPS theo thứ tự cần thiết.

## Các yêu cầu nghiệp vụ chưa nên tuyên bố đã hoàn thành

- Tính lương theo quy định doanh nghiệp thực tế hoặc đầy đủ BHXH/thuế TNCN.
- Máy chấm công, email/sms, ngân hàng, 2FA, API, ứng dụng desktop/mobile riêng.
- Test chạy thành công 100%, coverage đạt ngưỡng hay khả năng chạy production (chưa có xác nhận).

## Gợi ý phân chia kỹ thuật

- **Frontend:** `resources/views`, `public/css`, `public/js` — giữ tên route đã có.
- **Backend:** `app/Http`, `app/Services`, `routes/web.php` — viết thêm test cho nghiệp vụ khi sửa.
- **Database & Security:** `database/migrations`, `app/Models`, `app/Policies`, `app/Http/Middleware`, `config/auth.php`, `tests/Feature` — giữ data và điều kiện role đồng nhất.

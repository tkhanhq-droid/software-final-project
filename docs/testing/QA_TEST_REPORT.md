# BÀN GIAO KẾT QUẢ KIỂM THỬ (QA)

**Dự án:** Employee Payroll Management – Quản lý nhân sự và tính lương  

## 1. Những phần mình đã kiểm tra

Mình đã chạy bộ kiểm thử tự động hiện có của dự án và xem xét kết quả theo các chức năng chính. Mục đích là kiểm tra xem các luồng quản lý nhân sự, chấm công, nghỉ phép và tính lương có hoạt động nhất quán hay không, đặc biệt là những tình huống dễ ảnh hưởng tới dữ liệu và quyền truy cập.

Các nội dung được bộ test kiểm tra gồm:

- **Đăng nhập và phân quyền:** đăng nhập đúng/sai mật khẩu, khóa tài khoản, giới hạn số lần đăng nhập sai, phiên đăng nhập, CSRF và quyền truy cập của từng vai trò.
- **Quản lý nhân sự và phòng ban:** thêm, sửa, ngừng hoạt động nhân viên/phòng ban; kiểm tra dữ liệu trùng, dữ liệu không hợp lệ và hạn chế quyền thao tác.
- **Chấm công:** ghi nhận công đúng nhân viên, tránh chấm công trùng, điều chỉnh giờ công có lý do và xử lý thiếu giờ làm.
- **Nghỉ phép:** gửi đơn, duyệt hoặc từ chối đơn, hủy đơn, tính số ngày phép còn lại, xử lý nghỉ không lương và đơn nghỉ trùng lịch.
- **Tính lương:** đối chiếu các trường hợp đủ công, thiếu giờ, có phép năm, nghỉ ốm, nghỉ không lương, vào làm giữa tháng, thưởng chuyên cần, khấu trừ và cách giữ nguyên dữ liệu kỳ lương đã chốt.
- **Phiếu lương, báo cáo và xuất file:** quyền xem phiếu lương, thống kê nhân sự, bộ lọc báo cáo, xuất CSV và xử lý dữ liệu có nguy cơ bị diễn giải thành công thức trong CSV.

Những nội dung trên được xác nhận ở **phạm vi các kịch bản mà bộ kiểm thử hiện có đã thực thi**; không đồng nghĩa mọi tình huống sử dụng đều đã được kiểm tra.

## 2. Kết quả chạy kiểm thử

Khi chạy lệnh sau tại thư mục gốc của dự án:

```powershell
php artisan test
```

Kết quả trên máy mình:

| Nội dung | Kết quả |
|---|---:|
| Tổng số bài test | 85 |
| Số bài test chạy thành công | 85 |
| Số bài test thất bại | 0 |
| Tổng số assertions | 763 |
| Thời gian chạy | 83,95 giây |

Trong lần chạy này, **85/85 bài test đều thành công**. Mình chưa ghi nhận lỗi từ đầu ra PHPUnit. Đây là kết quả của bộ kiểm thử tự động, chưa phải xác nhận hệ thống hoàn toàn không có lỗi hoặc đã kiểm thử đầy đủ trên tất cả trình duyệt và môi trường triển khai.

Các file test hiện có được chạy bao gồm `BaoCaoNhanSuTest`, `ChinhSachLuongTest`, `DangNhapTest`, `DuyetNghiPhepTest`, `NangCapPhongBanCuTest`, `NghiepVuHoanChinhTest`, `PhongBanTest`, `TuanBaHoanThienTest`, `TuanHaiTest` và `XuatBangLuongTest`.

## 3. Mười test case tiêu biểu

Dưới đây là 10 tình huống quan trọng mình tổng hợp để nhóm tiện đối chiếu khi chỉnh sửa chức năng hoặc kiểm tra lại sau này. Danh sách này là **bản tóm tắt các kịch bản kiểm thử**.

| Mã | Test case | Nội dung kiểm tra |
|---|---|---|
| TC-01 | Đăng nhập và phân quyền | Kiểm tra tài khoản hợp lệ, tài khoản bị khóa và việc truy cập trang theo vai trò. |
| TC-02 | Thêm và cập nhật nhân viên | Kiểm tra dữ liệu nhân viên khi tạo mới, chỉnh sửa và ngừng hoạt động. |
| TC-03 | Quản lý phòng ban | Kiểm tra tạo/sửa phòng ban, mã trùng và phòng ban đang có nhân viên. |
| TC-04 | Chấm công hằng ngày | Kiểm tra ghi nhận công đúng người và ngăn chấm công trùng. |
| TC-05 | Điều chỉnh giờ công | Kiểm tra việc HR chỉnh sửa giờ làm, yêu cầu lý do và dữ liệu giờ không hợp lệ. |
| TC-06 | Đăng ký và duyệt nghỉ phép | Kiểm tra luồng gửi đơn, duyệt/từ chối và cập nhật số dư phép. |
| TC-07 | Nghỉ không lương và thiếu giờ | Kiểm tra việc phản ánh nghỉ không lương, thiếu giờ vào khoản khấu trừ. |
| TC-08 | Tính lương theo kỳ | Kiểm tra tính lương dựa trên công, phép và chính sách của kỳ lương. |
| TC-09 | Chốt kỳ và bảo vệ phiếu lương | Kiểm tra dữ liệu kỳ đã chốt và quyền xem phiếu lương cá nhân. |
| TC-10 | Báo cáo và xuất CSV | Kiểm tra dữ liệu báo cáo, bộ lọc, quyền xuất và định dạng CSV. |

## 5. Cách kiểm tra lại

Mọi người mở Terminal ở thư mục gốc dự án và chạy:

```powershell
php artisan test
```

Nếu cần kiểm tra riêng các file test liên quan tới chấm công, nghỉ phép hoặc lương thì có thể chạy từng file trong `tests/Feature/`, ví dụ:

```powershell
php artisan test tests/Feature/ChinhSachLuongTest.php
php artisan test tests/Feature/DuyetNghiPhepTest.php
php artisan test tests/Feature/NghiepVuHoanChinhTest.php
```

Nên lưu lại kết quả kiểm thử sau mỗi đợt sửa chức năng để dễ đối chiếu với mốc **85 tests / 763 assertions** của lần chạy này. Nếu số lượng test thay đổi vì nhóm bổ sung hoặc sửa test, cần so sánh theo nội dung và kết quả thực tế thay vì chỉ nhìn vào số lượng.

## 6. Kết luận bàn giao

Tóm lại, mình đã thực hiện chạy bộ kiểm thử tự động của dự án và ghi nhận **85 bài test thành công, không có bài test thất bại trong lần chạy này**. Các kịch bản đang bao phủ những phần quan trọng như đăng nhập, quản lý nhân sự, chấm công, nghỉ phép, tính lương và xuất báo cáo.

Mình tổng hợp lại **10 test case tiêu biểu** ở trên để cả nhóm dễ nắm phạm vi đã kiểm tra và có cơ sở kiểm thử lại khi phát triển thêm. Mong mọi người ưu tiên chạy lại test sau khi chỉnh sửa các chức năng liên quan đến dữ liệu công, phép và lương để tránh phát sinh lỗi ảnh hưởng đến hệ thống của dự án.

# Tuần 4 — Xuất bảng lương đã chốt

Ngày thực hiện: 28/10/2026. Kế thừa commit `111df91` của tuần 3.

## Vì sao làm phần này?

Tuần 3 hoàn thiện công và phép, là dữ liệu đầu vào tính lương. Tuần 4 bổ sung bước lấy kết quả sau khi Admin tính, kiểm tra và chốt kỳ: tải CSV để đối chiếu hoặc lưu cùng hồ sơ kỳ lương. Chức năng tính/chốt lương đã có từ trước; lần này bổ sung xuất dữ liệu.

## Cách dùng

1. Đăng nhập Admin/Payroll, mở Bảng lương.
2. Chọn một kỳ đã chốt; nút **Tải CSV đã chốt** xuất hiện dưới trạng thái kỳ.
3. Bấm tải để nhận file có tên như `bang-luong-2026-09.csv`.
4. Mở bằng phần mềm bảng tính. Nếu dữ liệu nằm chung một cột, dùng nhập từ Text/CSV, chọn UTF-8 và dấu phân cách phẩy. Chọn kiểu Text cho cột mã nhân viên nếu cần giữ số 0 đầu mã.
5. Đối chiếu thực nhận với bảng lương và chi tiết phiếu trên website.

Kỳ đang tính hoặc chưa kiểm tra chưa có nút tải. Nhập URL trực tiếp cũng bị kiểm tra ở máy chủ. CSV chứa toàn bộ nhân viên trong kỳ, không chỉ 15 dòng ở trang hiện tại. Không tự chốt kỳ hiện tại chỉ để tải file; quy tắc chốt sau khi tháng kết thúc vẫn giữ nguyên.

## Các file và luồng code

`routes/web.php` khai báo GET `/payroll/periods/{id}/export` trong nhóm đã có `auth`, `employee.active` và vai trò Payroll. Khách phải đăng nhập; HR và Employee không được tải bảng tổng hợp lương của mọi người.

`LuongController::xuat()` nhận ID kỳ và service qua dependency injection của Laravel, rồi chuyển việc tạo file cho service. Controller chỉ nối HTTP với xử lý nghiệp vụ, không tính lại tiền lương.

`app/Services/XuatBangLuongService.php` thực hiện:

1. Tìm kỳ theo ID; không tồn tại trả 404.
2. Kiểm tra trạng thái FINALIZED; vi phạm báo lỗi nghiệp vụ.
3. Lấy toàn bộ phiếu theo `period_id`, sắp theo nhân viên. Không dùng paginator của màn hình, không trộn dữ liệu kỳ khác.
4. Chặn kỳ rỗng hoặc kỳ có phiếu chưa FINALIZED để tránh xuất bảng không nhất quán.
5. Tạo phản hồi tải file qua `streamDownload()`. Không tạo file chứa lương trên public hoặc thay đổi database.
6. Ghi BOM UTF-8, dòng tiêu đề rồi từng dòng bằng `fputcsv()`. Hàm này xử lý dấu phẩy, dấu ngoặc kép và xuống dòng trong ô; không tự nối ô bằng dấu phẩy.
7. Đóng stream bằng `finally`, kể cả khi có lỗi trong quá trình ghi.

## Vì sao dùng snapshot?

`employee_name`, `employee_code_snapshot` và `base_salary_snapshot` là thông tin lưu trong phiếu khi tính lương. Nếu sau tháng 9 nhân viên đổi tên/mã hoặc được tăng lương, xuất lại tháng 9 phải dùng dữ liệu tháng 9. Vì vậy service không lấy giá trị mới từ bảng employees.

Các cột tiền lấy trực tiếp từ phiếu đã chốt, không áp lại công thức theo cấu hình hôm nay. File xuất gồm kỳ, mã/tên, ngày công, lương cơ bản, lương theo công, phụ cấp, thưởng, tổng thu nhập, thuế, bảo hiểm, khấu trừ khác và thực nhận. Tiền không thêm ký hiệu ₫ hay dấu tách hàng nghìn để thuận tiện đối chiếu.

Phiếu lịch sử thiếu snapshot/ngày công để trống ô tương ứng; không tự dùng dữ liệu hiện tại hoặc biến dữ liệu thiếu thành 0.

## Vì sao có bước bảo vệ ô CSV?

Tên/mã là dữ liệu nhập tay. Một ô bắt đầu bằng `=`, `+`, `-`, `@` hoặc ký tự điều khiển có thể được phần mềm bảng tính xử lý đặc biệt. `oAnToan()` thêm dấu nháy đơn ở đầu các giá trị này để xuất dưới dạng văn bản. Kiểm thử bao gồm dấu cách trước ký tự công thức và tab/xuống dòng. Đây không phải công thức tính lương; nó chỉ bảo vệ cách đọc file.

Header `Cache-Control: private, no-store` yêu cầu trình duyệt/proxy không lưu cache phản hồi. File mà Admin chủ động tải xuống vẫn nằm trên máy của Admin.

## Kiểm thử

`tests/Feature/XuatBangLuongTest.php` gồm 6 ca, 81 assertions:

- Tiếng Việt, dấu phẩy/ngoặc kép, các khoản tiền và snapshot sau khi đổi hồ sơ; xuất không sửa phiếu.
- Khách, HR và Employee bị chặn.
- DRAFT/CALCULATED/REVIEWED không được xuất; kỳ không tồn tại trả 404; giao diện chỉ hiện nút sau chốt.
- Xuất 18 nhân viên, vượt giới hạn phân trang; không lẫn kỳ khác.
- Bảo vệ các ô có thể bị hiểu là công thức.
- Kỳ rỗng hoặc chứa phiếu chưa chốt bị từ chối.

Các fixture tạo kỳ qua service tính → điều chỉnh → kiểm tra → chốt để kiểm tra luồng tích hợp. Một số test cố ý sửa dữ liệu thử để mô phỏng dữ liệu bất thường. Tất cả chạy bằng SQLite :memory:, không sửa MySQL của nhóm.

Lệnh chạy từ thư mục có artisan:

```powershell
& C:\xampp\php\php.exe artisan test --compact
& C:\xampp\php\php.exe artisan test --compact --filter=XuatBangLuongTest
```

Kết quả kiểm thử và nội dung commit tuần 4 nằm ở bộ tài liệu nộp bài gốc, không được đưa vào bản source phần mềm đã dọn gọn. Hãy chạy lại `php artisan test` để lấy kết quả hiện tại.

## Phạm vi và hướng mở rộng

CSV phục vụ đối chiếu, chưa phải định dạng chuyển khoản ngân hàng, không có số tài khoản và không gửi tiền. Chưa thêm xuất Excel có định dạng hoặc tích hợp hệ thống bên ngoài.

Phản hồi ghi file theo stream, nhưng danh sách của kỳ hiện được nạp vào bộ nhớ trước khi ghi để kiểm tra toàn bộ trạng thái. Với dữ liệu lớn cần đánh giá bộ nhớ và cách đọc theo lô. Lần này chưa kiểm thử tải lớn, trình duyệt trực tiếp hoặc MariaDB thật; kết quả kiểm thử HTTP không thay thế các xác nhận đó.

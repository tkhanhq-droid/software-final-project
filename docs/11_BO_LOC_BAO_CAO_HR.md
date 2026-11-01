# Bổ sung tuần 4 — Bộ lọc báo cáo HR

Ngày thực hiện: 28/10/2026. Phần này bổ sung cùng đợt xuất CSV bảng lương, chưa tạo commit riêng.

## Cách sử dụng

Đăng nhập HR → Báo cáo → chọn tháng, phòng ban, trạng thái nhân viên → tùy chọn **Chỉ có đơn chờ** → **Áp dụng bộ lọc**.

Màn hình hiển thị số nhân viên phù hợp, tổng giờ ghi nhận và tổng đơn chờ. **Tải CSV** xuất đúng kết quả đang hiển thị; **Xóa bộ lọc** bỏ phòng ban/trạng thái/đơn chờ và giữ tháng. Khi thay lựa chọn nhưng chưa bấm Áp dụng, kết quả và CSV vẫn theo bộ lọc đã áp dụng trước đó.

Danh sách phòng ban gồm cả phòng ngừng hoạt động để tra cứu nhân sự cũ. Mặc định gồm cả nhân viên ACTIVE và INACTIVE, cũng như nhân viên chưa phân phòng. Khi chọn phòng cụ thể, người chưa phân phòng không nằm trong kết quả đó.

Phòng ban và trạng thái là thông tin **hiện tại** của hồ sơ. Báo cáo này không có snapshot phòng ban lịch sử. Tổng giờ ghi nhận không phải số ngày công tính lương: báo cáo chưa áp giới hạn giờ/ngày, phép hưởng lương hoặc các quy tắc khác của LuongService.

## Giải thích code

### Controller kiểm tra yêu cầu

`NghiepVuController::baoCao()` validate tháng, ID phòng ban tồn tại, trạng thái ACTIVE/INACTIVE và cờ boolean. Giá trị không hợp lệ phải báo lỗi thay vì âm thầm bỏ bộ lọc. Tháng để trống tiếp tục dùng tháng hiện tại.

Controller chuyển bộ lọc đã chuẩn hóa cho `BaoCaoNhanSuService`, rồi dùng cùng một tập `rows` cho màn hình, các số tổng hợp và CSV. Cách này tránh màn hình lọc một kiểu nhưng file tải xuống lại chứa toàn công ty.

Route vẫn chỉ cho HR; thêm bộ lọc không mở rộng quyền đọc dữ liệu cho Employee hay Payroll.

### Service tổng hợp dữ liệu

`app/Services/BaoCaoNhanSuService.php` tạo hai truy vấn con:

- Công: nhóm theo nhân viên, SUM(total_hours) trong tháng.
- Phép: nhóm theo nhân viên, COUNT các đơn PENDING có khoảng ngày giao với tháng.

Sau đó nối hai kết quả này vào employees bằng LEFT JOIN. Nhân viên chưa có công hoặc đơn vẫn có mặt; COALESCE đưa số thiếu về 0.

**Vì sao phải nhóm trước khi nối?** Nếu một người có 2 bản ghi công và 3 đơn nghỉ, nối trực tiếp hai bảng có thể tạo 6 dòng, khiến SUM giờ và COUNT đơn bị tăng sai. Nhóm từng bảng còn một dòng/người trước khi nối tránh được lỗi đó.

Khoảng công dùng **từ đầu tháng, nhỏ hơn đầu tháng kế tiếp**. Ví dụ tháng 10: `>= 2026-10-01` và `< 2026-11-01`. Cách này bao gồm cả ngày 31/10 ngay cả khi giá trị lưu kèm giờ, đồng thời loại đúng ngày 01/11.

Đơn chờ giao tháng nếu ngày bắt đầu nhỏ hơn đầu tháng kế tiếp và ngày kết thúc lớn hơn hoặc bằng đầu tháng đang xem. Một đơn dài giao hai tháng sẽ xuất hiện trong báo cáo của cả hai tháng; con số là số đơn, không phải số ngày nghỉ.

Điều kiện bộ lọc được truyền qua query builder với tham số ràng buộc; không nối dữ liệu người dùng vào chuỗi SQL. Một truy vấn tổng hợp trả về toàn bộ danh sách, không chạy thêm hai truy vấn công/phép cho mỗi nhân viên.

### Giao diện và CSV

`resources/views/admin/bao-cao.blade.php` hiển thị các lựa chọn đã áp dụng, nút xóa lọc, tổng hợp và kết quả rỗng. Link CSV được tạo từ cùng bộ lọc đã validate. Blade escape tên/phòng ban khi hiển thị.

CSV giữ năm cột cũ để không đổi cấu trúc file đã có. Các ô có dấu công thức sau khoảng trắng được thêm nháy đơn. File có BOM UTF-8 và header no-store. Không ghi thêm bản báo cáo xuống public, không thay đổi database.

## Kiểm thử mới

`tests/Feature/BaoCaoNhanSuTest.php`: 6 tests, 46 assertions.

1. Tổng giờ và đơn đúng biên tháng, không nhân bản khi nhiều công/nhiều đơn.
2. Kết hợp phòng ban + trạng thái + đơn chờ; tải qua link CSV thực tế trong HTML và đối chiếu nội dung.
3. Tra cứu nhân viên ngừng hoạt động; báo cáo rỗng có tổng 0, CSV chỉ có tiêu đề.
4. Chặn khách/sai vai trò, từ chối tham số bộ lọc sai.
5. Bảo vệ ô CSV bắt đầu bằng khoảng trắng rồi dấu bằng.
6. Số truy vấn của service giữ nguyên một truy vấn khi tăng dữ liệu từ 3 lên 23 nhân viên.

Chạy từ thư mục artisan:

```powershell
& C:\xampp\php\php.exe artisan test --compact --filter=BaoCaoNhanSuTest
```

Tests sử dụng SQLite :memory:. Chưa đo thời gian với dữ liệu lớn, chưa xác nhận kế hoạch thực thi MariaDB và chưa kiểm tra giao diện trực tiếp bằng trình duyệt trong phần bổ sung này.

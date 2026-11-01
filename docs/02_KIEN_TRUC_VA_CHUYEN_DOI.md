# 02 — Kiến trúc phần mềm và cách chuyển đổi từ hai ZIP

## Quyết định tích hợp

- **ZIP 1** (`lap-trinh-web-cuoi-ki.zip`): thực tế đã chứa dự án `employee-payroll-management/hr-payroll` có nghiệp vụ mở rộng và test; lấy làm **nền tảng chạy chính**.
- **ZIP 2** (`employee-payroll-management.zip`): Laravel 12 sơ bộ với `LoginController`, `DepartmentController`, các model `Employee`, `Department`, `Role`, `User`; chức năng đã được ZIP 1 mở rộng bằng `DangNhapController`, `PhongBanController`, `NhanVienController`, `LuongController`, `NghiepVuController`... **Không sao chép đồng thời hai bộ controller/model và migration**, vì sẽ tạo phiên bản nghiệp vụ trùng, class và bảng DB không đồng nhất.
- Tái sử dụng `.editorconfig`, `.gitattributes` từ khung; giữ `composer.lock` và migrations/tập test của ZIP 1.
- Đưa `artisan`, `app`, `resources`, `routes`, `database` lên **cùng một cấp thư mục gốc** thay vì `lap-trinh-web-cuoi-ki/employee-payroll-management/hr-payroll/`.
- Giữ tên lớp tiếng Việt từ source hoàn chỉnh; đổi tên ồ ạt sang tiếng Anh có thể phá liên kết model, route, policy, tests; dành refactor có kiểm thử cho giai đoạn sau.

## Cấu trúc chuẩn Laravel + lớp nghiệp vụ

```text
employee-payroll-management/
  app/
    Http/Controllers/      <- nhận request, trả view/redirect/CSV
    Http/Requests/         <- validate form/đăng nhập
    Http/Middleware/       <- chặn truy cập không hợp lệ
    Models/                <- entity/quan hệ Eloquent
    Policies/              <- quyền phòng ban
    Services/              <- quy tắc xử lý chấm công, nghỉ, lương, báo cáo, export
    Providers/             <- đăng ký policy, giới hạn login
  routes/web.php           <- URL, middleware và vai trò
  resources/views/         <- Frontend Blade (33 view)
  public/css, public/js    <- giao diện tĩnh
  database/migrations/     <- nguồn dữ liệu chuẩn (8 migration)
  database/seeders/        <- dữ liệu thử nghiệm
  config/                  <- cấu hình Laravel và HR
  tests/Feature/           <- kiểm thử nghiệp vụ và quyền
  storage/                 <- các thư mục runtime rỗng, không chứa log/dữ liệu của người dùng
  tools/chuan-bi-local.php <- script cài mới SQLite
  docs/                    <- hướng dẫn và hồ sơ kỹ thuật
```

## Luồng xử lý kiến trúc

```text
Người dùng (Browser)
    -> Route + Middleware (auth, employee.active, role)
    -> Controller + FormRequest (kiểm tra đầu vào)
    -> Services (NghiepVu, ChamCongService, NghiPhepService, LuongService, ...)
    -> Models (Eloquent) / Query Builder -> MySQL / SQLite
    -> View Blade hoặc CSV -> Trình duyệt
```

## Phân chia các mô-đun cho nhóm

| Mô-đun | Controller chính | Nghiệp vụ / Model |
|---|---|---|
| Đăng nhập và phiên | `Auth/DangNhapController`, `DashboardController` | `DangNhapRequest`, `NhanVien`, middleware |
| Nhân sự / Phòng ban | `NhanVienController`, `PhongBanController` | `NhanVien`, `PhongBan`, `PhongBanPolicy` |
| Chấm công | `NghiepVuController`, `CongNhanVienController`, `QuanTriController` | `ChamCongService`, `ChamCong` |
| Nghỉ phép | `NghiepVuController`, `QuanTriController`, `CongNhanVienController` | `NghiPhepService`, `DonNghiPhep`, `NgayNghiTheoNam` |
| Tiền lương | `LuongController`, `CongNhanVienController` | `LuongService`, `XuatBangLuongService`, `BangLuong` |
| Quản trị / báo cáo | `HeThongController`, `QuanTriController`, `NghiepVuController` | `BaoCaoNhanSuService`, `NghiepVu` |

## File được bỏ và lý do

| Loại | Lý do |
|---|---|
| `.git/` ở cả ZIP, log, file cache, `tmp/` | Không phải mã nguồn ứng dụng và có thể mang dữ liệu máy cũ |
| `.env`, `.env.testing`, `database/database.sqlite`, bản backup/SQL dump | Không đưa key, mật khẩu, dữ liệu cá nhân vào source phát hành |
| `vendor/`, `node_modules/` | Cài lại bằng `composer install`; giữ `composer.lock` để tái lập phiên bản |
| `submission/`, PDF, ảnh, XML test và tài liệu tuần cũ | Chỉ là sản phẩm nộp bài tuần trước, không thuộc phần mềm chạy |
| `schema.sql` thiết kế sơ bộ cũ | Tránh import nhầm schema không đầy đủ; sử dụng `database/migrations` |
| Bộ controller/model/view/test sơ bộ của ZIP 2 | Trùng chức năng nhưng kém cập nhật hơn phiên bản web; chỉ lấy cấu trúc và quy ước |
| Script xuất báo cáo/PDF/web tĩnh một lần | Không phục vụ runtime ứng dụng; giữ script khởi tạo SQLite hữu ích |
| `resources/js` và file cấu hình Vite của khung 2 | Source hoàn chỉnh dùng `public/js`, `public/css` trực tiếp, không có npm build |

## Lưu ý

Đây là **đóng gói và chuẩn hóa để tiếp tục phát triển**, không phải tuyên bố đã chuyển sang ứng dụng cài đặt trên Windows. Nghiệp vụ được giữ nguyên; chưa thay đổi biểu thức tính lương hoặc quy trình duyệt để tránh tác dụng phụ.

# 05 — Kết quả kiểm tra bản source sau khi dọn gọn

**Kiểm tra cấu trúc và static QA tại thời điểm đóng gói**

| Kiểm tra | Kết quả |
|---|---|
| PHP syntax (`php -l`) với code ứng dụng, config, routes, migrations, seeders, tests, tools | Không có lỗi cú pháp |
| `php artisan route:list --json` (dùng vendor của bản nguồn trong môi trường kiểm tra, không đóng gói vendor) | Khởi tạo **61 route** |
| View Blade hiện hữu | **33** file |
| Kiểm tra `view('...')` tĩnh có file thực tế | Không thấy tên view thiếu |
| Kiểm tra `route('...')` tĩnh | Chỉ phát hiện `route('phongBan')`, `route('nhanVien')` trong FormRequest, thực chất là `$this->route(...)` dùng tham số binding, **không phải route name lỗi** |
| Migration | **8** file |
| PHP test methods trong bản source sạch | **73** (đã bỏ 1 ExampleTest mặc định không mang ý nghĩa nghiệp vụ; nguồn gốc có 74) |
| Kiểm tra ZIP | Không lỗi nén |
| Kiểm tra dữ liệu không nên phát hành | Không kèm `.env` thật, SQLite gốc, file backup, log, vendor hay tài liệu nộp bài cũ |

**Giới hạn thực tế:** **Chưa chạy được PHPUnit và migration lên MySQL/SQLite** trong môi trường đóng gói vì PHP CLI tại đây thiếu `dom`, `mbstring`, `xmlwriter`, `pdo_sqlite`/driver DB. Câu “73 test” nghĩa là **73 hàm test có trong source**, không phải “73/73 Pass”. Trước khi ghi vào báo cáo kết môn, cần chạy test thật trên máy nhóm và chụp lại kết quả.

Các script sinh HTML/PDF, công cụ kiểm tra web tĩnh và artefact tuần trước đã loại bỏ vì không cần cho phần mềm đang phát triển.

# Chức năng và cách kiểm tra

## Nhân viên

- Chấm công vào/ra bằng thời gian máy chủ, mỗi ngày một bản ghi. Quên chấm ra thì nhờ HR chỉnh công.
- Gửi đơn nghỉ có ngày bắt đầu, kết thúc, loại nghỉ và lý do. Không nhận đơn trùng lịch đang chờ hoặc đã duyệt.
- Hủy đơn đang chờ bằng cách nhập lý do. Đơn đã duyệt cần HR xử lý hủy.
- Xem kết quả duyệt, người xử lý, ghi chú và số dư phép. Xem phiếu lương đã phát hành của chính mình.
- Xem hồ sơ, đổi mật khẩu và đọc thông báo.

Phép năm mặc định 12 ngày/năm, tính thứ Hai–thứ Sáu, không cộng dồn và chưa loại ngày lễ. Chỉ ANNUAL đã duyệt mới trừ số dư; khi HR hủy đơn thì số phép được hoàn lại. Số dư được tính từ hạn mức và các đơn đã duyệt, không lưu bằng cách trừ trực tiếp vào hạn mức.

## HR

- Thêm/sửa hồ sơ và tài khoản nhân viên; tìm theo tên, mã, phòng ban. Khóa tài khoản vẫn giữ lịch sử công/lương.
- Thêm/sửa/ngừng hoạt động phòng ban; chỉ xóa phòng ban không có nhân viên.
- Bổ sung/điều chỉnh công theo ngày: chọn nhân viên/ngày, bấm **Tải dữ liệu công**, kiểm tra giờ hiện có rồi sửa. Bắt buộc có lý do; lưu người sửa và giá trị trước/sau.
- Duyệt hoặc từ chối đơn nghỉ. Ngày nghỉ không được trước ngày vào làm; kiểm tra lúc gửi và kiểm tra lại lúc duyệt. Từ chối bắt buộc có lý do. Không tự duyệt đơn của mình.
- Hủy đơn đã duyệt có lý do để hoàn phép. Không sửa phép hoặc công thuộc kỳ lương đã chốt.
- Xem báo cáo công và đơn chờ theo tháng; lọc phòng ban, trạng thái nhân viên hoặc chỉ người có đơn chờ. Tổng hợp, CSV và bản in phản ánh bộ lọc đã áp dụng.

## Admin

1. Đặt số ngày công chuẩn và giờ/ngày trong Cấu hình hệ thống.
2. Vào Bảng lương, chọn tháng và tạo kỳ.
3. Tính lương; nếu có bản ghi thiếu giờ vào/ra, nhờ HR bổ sung rồi tính lại.
4. Xem chi tiết từng nhân viên, nhập phụ cấp, thưởng và các khoản khấu trừ kèm ghi chú.
5. Xác nhận đã kiểm tra. Sau khi tháng kết thúc, tính lại lần cuối, kiểm tra và chốt/phát hành.
6. Sau khi chốt, bấm **Tải CSV đã chốt** để đối chiếu toàn bộ nhân viên và các khoản tiền trong kỳ. CSV dùng thông tin đã lưu của kỳ; HR và Employee không được tải bảng tổng hợp này.

Kỳ lương chuyển qua `DRAFT → CALCULATED → REVIEWED → FINALIZED`. Thay đổi công, phép hoặc hồ sơ ảnh hưởng kỳ chưa chốt sẽ yêu cầu tính lại. Kỳ đã chốt không sửa; nhân viên nhận thông báo và xem được phiếu lương.

Admin còn có thể đổi vai trò, khóa/mở khóa và đặt lại mật khẩu tài khoản. Không tự gỡ quyền Admin hoặc khóa mình, không loại bỏ HR/Admin hoạt động cuối cùng. Mật khẩu hoặc quyền thay đổi sẽ vô hiệu hóa phiên đăng nhập cũ. Nhật ký ghi các thao tác nghiệp vụ, không ghi mật khẩu.

## Công thức lương

```text
Ngày công quy đổi = tổng giờ được tính / số giờ chuẩn mỗi ngày
Lương theo công = lương cơ bản × ngày công quy đổi / ngày công chuẩn
Tổng thu nhập = lương theo công + phụ cấp + thưởng
Thực nhận = tổng thu nhập − thuế − bảo hiểm − khấu trừ khác
```

Ngày công được làm tròn 2 số thập phân và không vượt ngày chuẩn. Mỗi ngày tối đa số giờ chuẩn. Phép năm đã duyệt vào ngày làm việc được tính một ngày công; ngày vừa có công vừa có phép không tính hai lần. Chỉ tính thứ Hai–thứ Sáu từ ngày vào làm. Tiền làm tròn đến đồng; tổng khấu trừ không vượt tổng thu nhập.

Mặc định 26 ngày và 8 giờ/ngày là tham số bài tập, có thể chỉnh trước khi tạo kỳ. Thuế, bảo hiểm nhập tay; không phải bộ tính thuế theo pháp luật. Chưa tính OT, ca đêm, giờ nghỉ trưa tự động và ngày lễ.

Ví dụ: lương cơ bản 26.000.000, 26 ngày chuẩn, 2 ngày công quy đổi → lương theo công 2.000.000. Phụ cấp 100.000, thưởng 200.000, tổng khấu trừ 200.000 → thực nhận 2.100.000.

## Chạy thử liên thông

1. Nhân viên gửi đơn ANNUAL cho ngày làm việc chưa trùng lịch.
2. HR mở Nghỉ phép, xem đơn vừa gửi và duyệt.
3. Nhân viên tải lại trang: thấy kết quả, thông báo và số dư giảm.
4. HR hủy đơn đã duyệt, nhập lý do. Nhân viên thấy Đã hủy và phép được hoàn.
5. HR kiểm tra/bổ sung công; Admin tạo kỳ tháng hiện tại, tính và xem các khoản. Tháng đang diễn ra chỉ cho xem trước, chưa chốt.
6. Nhân viên xem/in một phiếu lương mẫu đã phát hành. Thử đổi ID sang phiếu của người khác phải bị từ chối.

## Đối chiếu bằng phpMyAdmin

Bật Apache và MySQL, mở http://localhost/phpmyadmin/, chọn database trong `.env` (máy đang dùng: `hr_payroll_web`). Gửi hoặc xử lý đơn trên website rồi tải lại bảng `pto_requests` để kiểm tra.

| Bảng | Dữ liệu |
|---|---|
| employees, departments, roles | Tài khoản/hồ sơ, phòng ban, vai trò |
| timecards | Giờ vào/ra, tổng giờ, thông tin điều chỉnh |
| pto_requests | Đơn và trạng thái PENDING/APPROVED/REJECTED/CANCELLED |
| pto_request_days | Ngày nghỉ được phân bổ theo năm |
| leave_balances | Hạn mức phép theo nhân viên/năm |
| payroll_periods | Kỳ lương, thông số, trạng thái và người chốt |
| payrolls | Phiếu lương, các khoản tiền và căn cứ tính |
| employee_notifications | Thông báo và thời điểm đọc |
| activity_logs | Nhật ký thao tác |
| system_settings | Tên đơn vị và thông số tính công |

```sql
SELECT p.id, e.full_name AS nhan_vien, p.leave_type,
       p.start_date, p.end_date, p.status,
       h.full_name AS nguoi_xu_ly, p.approved_at, p.review_note
FROM pto_requests p
JOIN employees e ON e.id = p.employee_id
LEFT JOIN employees h ON h.id = p.approved_by
ORDER BY p.id DESC;
```

Cột `approved_by` và `approved_at` ghi người/thời điểm xử lý cả khi từ chối. `leave_balances.entitled_days` vẫn là hạn mức (mặc định 12); số đã dùng được cộng từ đơn ANNUAL đã duyệt. Không sửa trực tiếp dữ liệu trên phpMyAdmin khi kiểm tra luồng nghiệp vụ.

## Kiểm thử tự động

Chạy `php artisan test --compact`. Các test kiểm tra phân quyền, sở hữu dữ liệu, xác thực, phòng ban, công, phép, số dư, tính/chốt lương và khóa kỳ. Database kiểm thử nằm trong bộ nhớ, tách khỏi MySQL đang dùng.

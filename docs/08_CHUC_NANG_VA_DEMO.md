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

1. Đặt giờ ca, giờ nghỉ trưa và mức thưởng chuyên cần trong Cấu hình hệ thống. Ngày chuẩn tự đếm thứ Hai–thứ Sáu của tháng.
2. Vào Bảng lương, chọn tháng và tạo kỳ.
3. Tính lương; nếu có bản ghi thiếu giờ vào/ra, nhờ HR bổ sung rồi tính lại.
4. Xem chi tiết từng nhân viên, nhập phụ cấp, thưởng và các khoản khấu trừ kèm ghi chú.
5. Xác nhận đã kiểm tra. Sau khi tháng kết thúc, tính lại lần cuối, kiểm tra và chốt/phát hành.
6. Sau khi chốt, bấm **Tải CSV đã chốt** để đối chiếu toàn bộ nhân viên và các khoản tiền trong kỳ. CSV dùng thông tin đã lưu của kỳ; HR và Employee không được tải bảng tổng hợp này.

Kỳ lương chuyển qua `DRAFT → CALCULATED → REVIEWED → FINALIZED`. Thay đổi công, phép hoặc hồ sơ ảnh hưởng kỳ chưa chốt sẽ yêu cầu tính lại. Kỳ đã chốt không sửa; nhân viên nhận thông báo và xem được phiếu lương.

Admin còn có thể đổi vai trò, khóa/mở khóa và đặt lại mật khẩu tài khoản. Không tự gỡ quyền Admin hoặc khóa mình, không loại bỏ HR/Admin hoạt động cuối cùng. Mật khẩu hoặc quyền thay đổi sẽ vô hiệu hóa phiên đăng nhập cũ. Nhật ký ghi các thao tác nghiệp vụ, không ghi mật khẩu.

## Công thức lương (cập nhật 03/11/2026)

```text
Ngày chuẩn = số ngày thứ Hai–thứ Sáu trong tháng
Giờ hưởng lương = giờ làm trong ca (loại nghỉ trưa) + giờ phép năm đã duyệt
Lương theo công = làm tròn đồng(lương cơ bản × giờ hưởng lương / (ngày chuẩn × giờ chuẩn/ngày))
Tổng thu nhập = lương theo công + phụ cấp + thưởng chuyên cần + thưởng khác
Thực nhận = tổng thu nhập − thuế − bảo hiểm − khấu trừ khác
```

Mặc định ca 08:00–17:00, nghỉ trưa 12:00–13:00, 8 giờ/ngày. Lấy giao của giờ vào/ra với hai khoảng làm việc; không lấy `total_hours` cũ để tính lương mới. Chấm 08:00–16:00 chỉ có 7 giờ trong ca. Không tự cộng OT hoặc bù đi muộn bằng giờ ngoài ca.

Phép năm đã duyệt hưởng đủ lương, không tính hai lần nếu cùng ngày có công. Nghỉ không lương và nghỉ ốm đã duyệt không trả lương công ty trong chính sách này; trợ cấp BHXH chưa xử lý. Ngày không có công và không có phép đã duyệt ghi “Vắng chưa có phép được duyệt”, cần HR đối chiếu. Bản ghi thiếu giờ vào/ra chặn tính. Công trùng nghỉ không lương/nghỉ ốm chặn tính để HR giải quyết. Đơn đang chờ duyệt chặn bước kiểm tra lương.

Chuyên cần mặc định 500.000đ, có thể cấu hình hoặc nhập 0 để tắt. Chỉ trả sau khi tháng kết thúc, nhân viên làm từ ngày làm việc đầu tiên của tháng và đủ toàn bộ công hưởng lương. Phép năm đã duyệt bảo toàn thưởng; thiếu giờ, nghỉ không lương, nghỉ ốm hoặc vắng làm mất điều kiện thưởng. Không phạt thêm vào lương cho ngày thiếu công.

Tháng đang chạy chỉ tính những ngày đã kết thúc ca; chưa tính ngày tương lai, chưa trả chuyên cần. Người vào làm giữa tháng chỉ tính từ ngày vào làm và không hưởng thưởng cả tháng. Ngày công hiển thị làm tròn 2 số, nhưng tiền tính bằng tổng giây trước khi làm tròn, tránh sai tiền ở ngày làm lẻ.

Kỳ mới lưu bản chụp chính sách. Kỳ mở đã có: chọn **Áp dụng cấu hình hiện tại & tính lại** để nâng cấp hoặc cập nhật chính sách. Thao tác giữ các khoản nhập tay, có nhật ký và thực hiện trong giao dịch; gặp lỗi thì giữ nguyên dữ liệu trước đó. Kỳ đã chốt giữ nguyên cả chính sách lẫn số tiền.

Ví dụ tháng 06/2026 có 22 ngày chuẩn: lương 22.000.000đ, đủ công → 22.500.000đ trước phụ cấp, thưởng khác và khấu trừ. Một ngày phép năm đã duyệt vẫn 22.500.000đ; một ngày nghỉ không lương hoặc vắng chưa có phép → 21.000.000đ. Xem chi tiết và kịch bản demo ở [Chính sách tính lương](09_CHINH_SACH_TINH_LUONG.md).

Chưa có lịch lễ/nghỉ bù, tăng ca, ca đêm, nghỉ riêng hưởng lương hoặc tự tính thuế/BHXH. Đây là chính sách nội bộ mô phỏng cho bài làm, chưa phải hệ thống bao phủ đầy đủ pháp luật lao động.

## Chạy thử liên thông

1. Nhân viên gửi đơn ANNUAL cho ngày làm việc chưa trùng lịch.
2. HR mở Nghỉ phép, xem đơn vừa gửi và duyệt.
3. Nhân viên tải lại trang: thấy kết quả, thông báo và số dư giảm.
4. HR hủy đơn đã duyệt, nhập lý do. Nhân viên thấy Đã hủy và phép được hoàn.
5. HR kiểm tra/bổ sung công; Admin tạo kỳ tháng hiện tại, tính và xem các khoản. Tháng đang diễn ra chỉ cho xem trước, chưa chốt.
6. Nhân viên xem/in một phiếu lương mẫu đã phát hành. Thử đổi ID sang phiếu của người khác phải bị từ chối.

## Đối chiếu cơ sở dữ liệu

Máy hiện tại dùng SQLite tại `database/database.sqlite`, không cần bật MySQL. Dùng `php artisan db:show` để xem danh sách bảng hoặc công cụ xem SQLite. Chỉ dùng phpMyAdmin nếu đã cấu hình dự án sang MySQL.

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

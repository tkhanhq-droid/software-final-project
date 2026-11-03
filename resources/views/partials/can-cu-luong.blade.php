@if($bangLuong->calculation_detail)
@php($detail=json_decode($bangLuong->calculation_detail,true))
@if(($detail['version']??1)===2)
<section class="section">
<h2>Căn cứ tính lương</h2>
<p>{{ $detail['is_provisional']?'Tạm tính':'Đã tính đủ kỳ' }} đến hết ngày {{ \Carbon\Carbon::parse($detail['calculated_through'])->format('d/m/Y') }}. Ngày hiện tại chỉ được tính sau khi ca kết thúc.</p>
<p class="hint">Lịch thứ Hai–thứ Sáu · {{ $detail['standard_days'] }} ngày chuẩn · {{ $detail['hours_per_day'] }} giờ/ngày · Ca {{ $detail['policy']['shift_start'] }}–{{ $detail['policy']['shift_end'] }} · Nghỉ trưa {{ $detail['policy']['break_start'] }}–{{ $detail['policy']['break_end'] }}.</p>
<dl class="details">
@foreach(['scheduled_days'=>'Ngày cần làm đã đến hạn (từ ngày vào làm)','worked_hours'=>'Giờ làm thực tế trong ca','annual_leave_days'=>'Ngày phép năm hưởng lương','unpaid_leave_days'=>'Ngày nghỉ không lương đã duyệt','sick_leave_days'=>'Ngày nghỉ ốm đã duyệt','unapproved_absence_days'=>'Ngày vắng chưa có phép được duyệt','short_hours'=>'Giờ thiếu trong các ngày có đi làm','unpaid_hours'=>'Tổng giờ không hưởng lương'] as $key=>$label)
<div><dt>{{ $label }}</dt><dd>{{ $detail['summary'][$key] }}</dd></div>
@endforeach
<div><dt>Thưởng chuyên cần tự động</dt><dd>{{ number_format($bangLuong->attendance_bonus??0) }} ₫</dd></div>
</dl>
<p class="notice">{{ $detail['bonus_reason'] }} Mức thưởng của kỳ: {{ number_format($detail['policy']['attendance_bonus']) }} ₫.</p>
<p class="hint">Lương theo công = lương cơ bản × tổng giờ hưởng lương / (ngày chuẩn × giờ chuẩn/ngày). Tính trước khi làm tròn ngày công; số tiền làm tròn đến đồng. Giờ không hưởng lương đã được loại khỏi công, không trừ thêm lần nữa. “Vắng chưa có phép được duyệt” cần HR đối chiếu, không tự kết luận vi phạm kỷ luật.</p>
<details><summary>Xem căn cứ tính công và phép từng ngày</summary><div class="table-wrap"><table><thead><tr><th>Ngày</th><th>Giờ làm trong ca</th><th>Giờ hưởng lương</th><th>Nguồn</th></tr></thead><tbody>
@forelse($detail['days'] as $day=>$info)<tr><td>{{ \Carbon\Carbon::parse($day)->format('d/m/Y') }}</td><td>{{ $info['worked_hours'] }}</td><td>{{ $info['paid_hours'] }}</td><td>{{ $info['source'] }}</td></tr>
@empty<tr><td colspan="4">Chưa có ngày làm việc đã kết thúc trong phạm vi tính.</td></tr>@endforelse
</tbody></table></div></details>
</section>
@else
<details class="section"><summary>Xem căn cứ tính công và phép (quy tắc cũ)</summary><div class="table-wrap"><table><thead><tr><th>Ngày</th><th>Giờ quy đổi</th><th>Nguồn</th></tr></thead><tbody>@foreach($detail['hours_by_day']??[] as $day=>$hours)<tr><td>{{ $day }}</td><td>{{ $hours }}</td><td>{{ in_array($day,$detail['annual_leave_days']??[])?'Phép năm đã duyệt':'Chấm công' }}</td></tr>@endforeach</tbody></table></div></details>
@endif
@endif

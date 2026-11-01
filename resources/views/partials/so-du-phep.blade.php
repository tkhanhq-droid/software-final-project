<div class="stats section">
    <div class="panel stat"><span>Phép năm {{ $soDu['nam'] }} được cấp</span><strong>{{ $soDu['duocCap'] }} <em>ngày</em></strong></div>
    <div class="panel stat"><span>Đã duyệt / đã sử dụng</span><strong>{{ $soDu['daDung'] }} <em>ngày</em></strong><small>Đơn đang chờ: {{ $soDu['dangCho'] }} ngày (chưa trừ)</small></div>
    <div class="panel stat"><span>Còn lại năm {{ $soDu['nam'] }}</span><strong>{{ $soDu['conLai'] }} <em>ngày</em></strong></div>
</div>
<p class="hint section">Quy tắc demo: {{ config('nghi-phep.ngay_phep_nam') }} ngày/năm, tính thứ Hai–thứ Sáu; chưa loại ngày lễ, không cộng dồn. Chỉ nghỉ phép năm đã duyệt mới trừ số dư; nghỉ ốm và nghỉ không lương không trừ.</p>

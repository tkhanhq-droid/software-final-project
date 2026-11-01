@if($don->status === 'CANCELLED')<strong>Đã hủy</strong><small class="cell-sub">{{ $don->cancelled_at?->format('d/m/Y H:i') }}</small><p class="wrap-text">{{ $don->cancel_reason }}</p>
@elseif($don->status !== 'PENDING')
    <div class="review-result">
        <strong>{{ $don->nguoiXuLy?->full_name ?? 'Dữ liệu cũ — chưa ghi người xử lý' }}</strong>
        <small class="cell-sub">{{ $don->approved_at?->format('d/m/Y H:i') ?? 'Chưa có thời điểm xử lý' }}</small>
        @if($don->review_note)<p class="wrap-text">{{ $don->review_note }}</p>@endif
    </div>
@else
    <span class="muted">Đang chờ HR xử lý</span>
@endif

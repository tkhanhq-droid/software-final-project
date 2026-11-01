@extends('layouts.app')
@section('title','Thông báo')
@section('content')
<p class="eyebrow">Không gian cá nhân</p><h1>Thông báo</h1><section class="panel">@forelse($danhSach as $item)<div class="activity"><div><strong>{{ $item->message }}</strong><small>{{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</small></div><span class="badge {{ $item->read_at?'':'pending' }}">{{ $item->read_at?'Đã đọc':'Chưa đọc' }}</span><form method="POST" action="{{ route('portal.notifications.read',$item->id) }}">@csrf<button class="secondary">Xem chi tiết</button></form></div>@empty<p class="empty">Chưa có thông báo. Kết quả nghỉ phép, chỉnh công và phiếu lương mới sẽ xuất hiện tại đây.</p>@endforelse @include('partials.phan-trang',['paginator'=>$danhSach])</section>
@endsection

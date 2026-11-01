@extends('layouts.app')
@section('title', 'Không có quyền truy cập')
@section('content')
    <section class="panel form-panel"><p class="eyebrow">403</p><h1>Không có quyền truy cập</h1><p>Vai trò của bạn không được thực hiện thao tác này. Liên hệ HR nếu bạn cần được kiểm tra quyền.</p><a class="button" href="{{ route('profile') }}">Về hồ sơ của tôi</a></section>
@endsection

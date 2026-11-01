@extends('layouts.app')
@section('title', 'Vui lòng thử lại sau')
@section('content')
    <section class="panel form-panel"><h1>Bạn gửi quá nhiều yêu cầu</h1><p>Vui lòng chờ một phút trước khi thử đăng nhập lại.</p><a class="button" href="{{ route('login') }}">Về đăng nhập</a></section>
@endsection

@extends('layouts.app')
@section('title', 'Đăng nhập')
@section('content')
    <div class="login">
        <p class="eyebrow">Không gian làm việc</p>
        <h1>Đăng nhập</h1>
        <p class="muted">Truy cập hồ sơ và các chức năng theo vai trò của bạn.</p>
        <div class="panel">
        <form method="POST" action="{{ route('login.store') }}">
            {{-- Laravel kiểm tra token này trước khi gọi controller. --}}
            @csrf

            <div class="field">
                <label for="email">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    maxlength="150"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    required
                    autofocus
                >

                @error('email')
                    <p class="error" id="email-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="password">Mật khẩu</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    required
                >

                @error('password')
                    <p class="error" id="password-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit">Đăng nhập</button>
        </form>
        </div>
    </div>
@endsection

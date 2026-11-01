<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DangNhapRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Đăng nhập dành cho khách; middleware guest được gắn ở route.
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'email.max' => 'Email không được quá 150 ký tự.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ];
    }

    public function xacThuc(): void
    {
        $khoaGioiHan = $this->khoaGioiHanDangNhap();
        $soLanToiDa = (int) config('hr.login_max_attempts');

        if (RateLimiter::tooManyAttempts($khoaGioiHan, $soLanToiDa)) {
            event(new Lockout($this));
            $soGiayCho = RateLimiter::availableIn($khoaGioiHan);

            throw ValidationException::withMessages([
                'email' => "Bạn đã thử đăng nhập quá nhiều lần. Vui lòng chờ {$soGiayCho} giây.",
            ]);
        }

        $thongTinDangNhap = $this->validated();
        $thongTinDangNhap['status'] = 'ACTIVE';

        // Auth tự so password với password_hash nhờ NhanVien::getAuthPasswordName().
        // Không truyền true ở tham số thứ hai vì DB chưa có remember_token.
        if (! Auth::attempt($thongTinDangNhap)) {
            RateLimiter::hit($khoaGioiHan, (int) config('hr.login_decay_seconds'));

            throw ValidationException::withMessages([
                'email' => 'Email hoặc mật khẩu không chính xác, hoặc tài khoản đã ngừng hoạt động.',
            ]);
        }

        RateLimiter::clear($khoaGioiHan);
    }

    private function khoaGioiHanDangNhap(): string
    {
        // Hash chỉ để tạo khóa cache gọn; không liên quan đến hash mật khẩu.
        return 'login:'.hash('sha256', $this->string('email')->toString().'|'.$this->ip());
    }
}

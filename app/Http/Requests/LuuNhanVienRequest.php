<?php

namespace App\Http\Requests;

use App\Models\{NhanVien, VaiTro};
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LuuNhanVienRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->coVaiTro(VaiTro::HR) ?? false; }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) $this->merge(['email' => mb_strtolower(trim($this->email))]);
        if (is_string($this->employee_code)) $this->merge(['employee_code' => strtoupper(trim($this->employee_code))]);
    }

    public function rules(): array
    {
        $nhanVien = $this->route('nhanVien');
        return [
            'employee_code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('employees')->ignore($nhanVien?->id)],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('employees')->ignore($nhanVien?->id)],
            'department_id' => ['required', Rule::exists('departments', 'id')->where(function ($q) use ($nhanVien) {
                $q->where('status', 'ACTIVE');
                if ($nhanVien?->department_id) $q->orWhere('id', $nhanVien->department_id);
            })],
            'position' => ['required', 'string', 'max:100'],
            'hire_date' => ['required', 'date_format:Y-m-d'],
            'base_salary' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'status' => ['required', Rule::in(['ACTIVE', 'INACTIVE'])],
            'password' => [$nhanVien instanceof NhanVien ? 'nullable' : 'required', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return ['required' => 'Vui lòng nhập :attribute.', 'unique' => ':attribute đã tồn tại.',
            'email.email' => 'Email không hợp lệ.', 'department_id.exists' => 'Chọn một phòng ban đang hoạt động.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.', 'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'base_salary.min' => 'Lương cơ bản không được âm.', 'employee_code.regex' => 'Mã chỉ gồm chữ, số, gạch ngang và gạch dưới.'];
    }

    public function attributes(): array
    {
        return ['employee_code' => 'mã nhân viên', 'full_name' => 'họ tên', 'email' => 'email', 'department_id' => 'phòng ban',
            'position' => 'chức vụ', 'hire_date' => 'ngày vào làm', 'base_salary' => 'lương cơ bản', 'password' => 'mật khẩu'];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\PhongBan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LuuPhongBanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $phongBan = $this->route('phongBan');

        return $phongBan instanceof PhongBan
            ? Gate::allows('update', $phongBan)
            : Gate::allows('create', PhongBan::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Str::upper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $maKhongTrung = Rule::unique('departments', 'code');
        $phongBan = $this->route('phongBan');

        if ($phongBan instanceof PhongBan) {
            // Lấy ID từ model đã được route binding; không tin ID do form gửi lên.
            $maKhongTrung->ignore($phongBan->id);
        }

        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/', $maKhongTrung],
            'name' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in(['ACTIVE', 'INACTIVE'])],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Vui lòng nhập mã phòng ban.',
            'code.max' => 'Mã phòng ban không được quá 20 ký tự.',
            'code.regex' => 'Mã chỉ gồm chữ A–Z, số, dấu gạch ngang hoặc gạch dưới.',
            'code.unique' => 'Mã phòng ban đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên phòng ban.',
            'name.max' => 'Tên phòng ban không được quá 100 ký tự.',
            'status.required' => 'Vui lòng chọn trạng thái.',
            'status.in' => 'Trạng thái không hợp lệ.',
        ];
    }
}

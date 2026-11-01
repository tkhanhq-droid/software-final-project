<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class NhanVien extends Authenticatable
{
    use Notifiable;

    protected $table = 'employees';

    protected $fillable = [
        'employee_code',
        'full_name',
        'email',
        'password_hash',
        'department_id',
        'role_id',
        'position',
        'hire_date',
        'base_salary',
        'status',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'base_salary' => 'decimal:2',
        ];
    }

    /**
     * Báo cho Laravel biết mật khẩu nằm trong password_hash,
     * thay vì cột password mặc định.
     */
    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    /**
     * Schema hiện chưa có remember_token,
     * vì vậy tạm thời tắt chức năng Remember me.
     */
    public function getRememberTokenName()
    {
        return '';
    }

    public function vaiTro(): BelongsTo
    {
        return $this->belongsTo(VaiTro::class, 'role_id');
    }

    public function coVaiTro(string ...$danhSachVaiTro): bool
    {
        // Không lấy role từ form/cookie. Quyền phải dựa vào bản ghi trong DB.
        return in_array($this->vaiTro?->name, $danhSachVaiTro, true);
    }

    public function phongBan(): BelongsTo
    {
        return $this->belongsTo(PhongBan::class, 'department_id');
    }
}

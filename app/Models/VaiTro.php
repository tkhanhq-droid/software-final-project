<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VaiTro extends Model
{
    // Dùng chung các tên này ở middleware, seeder và giao diện để tránh gõ sai.
    public const NHAN_VIEN = 'Employee';

    public const HR = 'HR Manager';

    public const PAYROLL = 'Payroll/Admin';

    // Giữ tên bảng cũ khi tên class chuyển sang tiếng Việt.
    protected $table = 'roles';

    public $timestamps = false;

    protected $fillable = [
        'name',
    ];

    public function nhanVien(): HasMany
    {
        return $this->hasMany(NhanVien::class, 'role_id');
    }
}

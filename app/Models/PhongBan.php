<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PhongBan extends Model
{
    // Nếu không khai báo, Laravel sẽ suy tên bảng từ PhongBan.
    protected $table = 'departments';

    protected $fillable = ['code', 'name', 'status'];

    public function nhanVien(): HasMany
    {
        return $this->hasMany(NhanVien::class, 'department_id');
    }
}

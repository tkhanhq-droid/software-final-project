<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BangLuong extends Model
{
    protected $table = 'payrolls';
    public $timestamps = false;
    protected $guarded = ['id'];
    public function nhanVien() { return $this->belongsTo(NhanVien::class, 'employee_id'); }
}

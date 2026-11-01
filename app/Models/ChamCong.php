<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChamCong extends Model
{
    protected $table = 'timecards';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['work_date' => 'date', 'check_in' => 'datetime', 'check_out' => 'datetime', 'total_hours' => 'decimal:2'];
    }
    public function nhanVien() { return $this->belongsTo(NhanVien::class, 'employee_id'); }
}

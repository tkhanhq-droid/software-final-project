<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DonNghiPhep extends Model
{
    protected $table = 'pto_requests';
    public $timestamps = false;
    protected $fillable = ['employee_id', 'leave_type', 'start_date', 'end_date', 'reason', 'status'];
    public const TRANG_THAI = ['PENDING' => 'Chờ duyệt', 'APPROVED' => 'Đã duyệt', 'REJECTED' => 'Từ chối', 'CANCELLED' => 'Đã hủy'];
    public const LOAI = ['ANNUAL' => 'Nghỉ phép năm', 'SICK' => 'Nghỉ ốm', 'UNPAID' => 'Nghỉ không lương'];
    protected function casts(): array { return ['start_date' => 'date', 'end_date' => 'date', 'approved_at' => 'datetime', 'cancelled_at'=>'datetime']; }
    public function nhanVien() { return $this->belongsTo(NhanVien::class, 'employee_id'); }
    public function nguoiXuLy() { return $this->belongsTo(NhanVien::class, 'approved_by'); }
    public function soNgayTheoNam() { return $this->hasMany(NgayNghiTheoNam::class, 'request_id'); }
}

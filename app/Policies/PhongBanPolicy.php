<?php

namespace App\Policies;

use App\Models\PhongBan;
use App\Models\NhanVien;
use App\Models\VaiTro;

class PhongBanPolicy
{
    // Module phòng ban hiện có cùng quy tắc cho mọi bản ghi: chỉ HR quản lý.
    // Sau này có thể thêm điều kiện theo phòng ban tại view/update.
    public function viewAny(NhanVien $nhanVien): bool
    {
        return $nhanVien->status === 'ACTIVE' && $nhanVien->coVaiTro(VaiTro::HR);
    }

    public function view(NhanVien $nhanVien, PhongBan $phongBan): bool
    {
        return $this->viewAny($nhanVien);
    }

    public function create(NhanVien $nhanVien): bool
    {
        return $this->viewAny($nhanVien);
    }

    public function update(NhanVien $nhanVien, PhongBan $phongBan): bool
    {
        return $this->viewAny($nhanVien);
    }
    public function delete(NhanVien $nhanVien, PhongBan $phongBan): bool { return $this->viewAny($nhanVien); }
}

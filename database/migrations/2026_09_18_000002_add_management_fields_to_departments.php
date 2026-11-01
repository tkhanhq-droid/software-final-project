<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            // Tạm cho NULL để thêm cột khi đã có phòng ban cũ.
            $table->string('code', 20)->nullable()->unique();
            $table->enum('status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->timestamp('updated_at')->nullable();
        });

        DB::table('departments')->orderBy('id')->chunkById(100, function ($danhSachPhongBan) {
            foreach ($danhSachPhongBan as $phongBan) {
                DB::table('departments')->where('id', $phongBan->id)->update([
                    // Mã sinh từ ID nên không trùng; giữ nguyên liên kết nhân viên.
                    'code' => 'DEP'.str_pad((string) $phongBan->id, 4, '0', STR_PAD_LEFT),
                    'updated_at' => $phongBan->created_at,
                ]);
            }
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->string('code', 20)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Hãy dùng migration mới để điều chỉnh, không xóa cột đã chứa dữ liệu phòng ban.');
    }
};

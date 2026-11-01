<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NgayNghiTheoNam extends Model
{
    protected $table = 'pto_request_days';
    public $timestamps = false;
    protected $guarded = ['id'];
}

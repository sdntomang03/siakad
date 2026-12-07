<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeCurveRule extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'nilai_batas_bawah' => 'decimal:2',
        'nilai_batas_atas' => 'decimal:2',
        'target_bawah' => 'decimal:2',
        'target_atas' => 'decimal:2',
    ];
}

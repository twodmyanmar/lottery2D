<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Result extends Model
{
    use HasFactory;

    protected $fillable = [
        'set',
        'value',
        'number', // တွက်ချက်ထားသော 2D number
        'status',
        'open_time', // ဥပမာ: 12:00, 16:30
        'recorded_at', // Record သိမ်းဆည်းသည့် အချိန်
    ];

    protected $casts = [

        'recorded_at' => 'datetime',
    ];

    public $timestamps = true;

    protected $table = 'results';
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    //

    protected $fillable = [
        'lable',
        'unique_name',
        'input_type',
        'value',
        'options',
        'class',
        'extra',
        'hint',
        'order_number',
        'status',
        'type'
    ];
}

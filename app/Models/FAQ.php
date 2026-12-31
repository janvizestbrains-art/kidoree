<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FAQ extends Model
{
    protected $table = 'faqs';
    protected $fillable = [
        "type",
        "question",
        "answer",
        "status"
    ];
    public function scopeActive()
    {
        return $this->where("status","Active");
    }
}

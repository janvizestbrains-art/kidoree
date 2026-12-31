<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Children extends Model
{
    protected $fillable = [
        "name",
        "slug",
        "profile_image",
        "birthday",
        "gender",
        "parent_id",
    ];
    public function parent()
    {
        return $this->belongsTo(User::class);
    }
}

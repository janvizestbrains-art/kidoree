<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Laravel\Passport\Contracts\OAuthenticatable;
use Illuminate\Support\Facades\Auth;
use App\Models\Device;


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function createCustomToken($name = 'API Token')
    {
        // Generate a random token string
         $token = bin2hex(random_bytes(50));

        // Store the token in the database (this is optional, depending on your needs)


        return $token; // Return the plain token
    }
    public function scopeDetails($query)
    {
        return $query->select(['id', 'name', 'email']);
    }

    public static function AddTokenToUser()
    {
        if ($user = Auth::user()) {
            app(\App\Services\DeviceRegistry::class)->register($user, request());
        }
    }


    public function childrens()
    {
        return $this->hasMany(Children::class);
    }

}

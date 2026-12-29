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

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;
    protected $guarded = [];
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */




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



    public function createCustomToken($name = 'API Token', $length = 60)
    {
        // Generate a random token string
        $token = bin2hex(random_bytes($length / 2));

        // Store the token in the database (this is optional, depending on your needs)
        $this->tokens()->create([
            'name' => $name,
            'token' => hash('sha256', $token),
            'abilities' => json_encode(['*']),
        ]);

        return $token; // Return the plain token
    }


    public static function AddTokenToUser()
    {
        $user = Auth::user();
        $device_id = request('device_id');

        // Not Allow multi device login
        Device::where('device_id', $device_id)->delete();

        $user->devices()->updateOrCreate(
            ['device_id' => $device_id], // Search for this device_id
            [
                'device_token' => request('device_token'),
                'type' => request('device_type'),
                'app_type' => request('app_type') ?? 'user',
                'os' => request('os') ?? '',
                'version' => request('version') ?? '',
                'time_zone' => request('time_zone') ?? '',
                'language' => request('language') ?? '',
            ]
        );
    }
}

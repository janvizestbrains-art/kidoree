<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use OpenApi\Spec\Flow\Password;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate([
            "name" =>"admin",
            "email" =>'admin@gmail.com',
            "password" =>Hash::make("123456"),
            "type"=>'admin',
        ]);
    }
}

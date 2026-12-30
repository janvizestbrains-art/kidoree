<?php

use App\Http\Controllers\Api\V1\GuestController;
use App\Http\Controllers\Api\V1\UserController;
use GuzzleHttp\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::group(['prefix' =>'V1' , 'middleware'=>['throttle:60,1']],function()
{

    Route::post('signup',[GuestController::class,'signup'])->middleware('throttle:signup');
    Route::post('login',[GuestController::class,'login'])->name('login')->middleware('throttle:login');

     Route::middleware('short.token')->group(function () {
     Route::post('logout', [UserController::class, 'logout']);
    Route::get('profile',[UserController::class, 'getProfile']);
    Route::post('profile/update',[UserController::class, 'updateProfile']);
    Route::post('profile/upload-photo',[UserController::class, 'uploadProfilePhoto']);
    Route::delete('profile/remove-photo',[UserController::class, 'removeProfilePhoto']);

  });

});



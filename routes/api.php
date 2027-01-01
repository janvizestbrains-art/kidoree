<?php

use App\Http\Controllers\Admin\V1\ContentController;
use App\Http\Controllers\Api\V1\ChildrenController;
use App\Http\Controllers\Api\V1\FaqController;
use App\Http\Controllers\Api\V1\GuestController;
use App\Http\Controllers\Api\V1\UserController;
use App\Models\User;
use GuzzleHttp\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::group(['prefix' =>'V1' , 'middleware'=>['throttle:60,1']],function()
{

    Route::post('signup',[GuestController::class,'signup'])->middleware('throttle:signup');
    Route::post('login',[GuestController::class,'login'])->name('login')->middleware('throttle:login');
      Route::post('version-check',[GuestController::class,'versionChecker']);
      Route::post("send-otp",[GuestController::class,'sendOtp'])



     Route::middleware('short.token')->group(function () {
     Route::post('logout', [UserController::class, 'logout']);
    Route::get('profile',[UserController::class, 'getProfile']);
    Route::post('profile/update',[UserController::class, 'updateProfile']);
    Route::post('profile/upload-photo',[UserController::class, 'uploadProfilePhoto']);
    Route::delete('profile/remove-photo',[UserController::class, 'removeProfilePhoto']);
    Route::post('profile/change-password',[UserController::class, 'changePassword']);
    Route::post("profile/send-otp",[UserController::class,'sendOtp']);
    Route::post('profile/change-email',[UserController::class,'changeEmail']);


    Route::group(['prefix' =>'children'],function()
    {
        Route::get('/details',[ChildrenController::class, 'childrenDetails']);
        Route::post('/add',[ChildrenController::class,'addChildren']);

    });

    Route::group(['prefix' =>'child'],function()
    {

        Route::post('/detail',[ChildrenController::class,'childDetail']);
        Route::post('/update',[ChildrenController::class, 'childUpdate']);
        Route::post('/update-image',[ChildrenController::class, 'updateChildImage']);
    });

        Route::group(['prefix' =>'content'],function()
        {
            Route::post('/faqs',[FaqController::class,'faqs']);
            Route::post('',[ContentController::class,'content']);
            Route::post('/social-links',[ContentController::class, 'socialLinks']);
        });
  });

});




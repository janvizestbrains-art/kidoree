<?php

use App\Http\Controllers\Api\V1\GuestController;
use GuzzleHttp\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::group(['prefix' =>'V1' , 'middleware'=>['throttle:60,1']],function()
{

    Route::post('signup',[GuestController::class,'signup'])->middleware('throttle:signup');

});

<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['guest']], function(){
    Route::get('login/acl', [LoginController::class, 'redirectToProvider']);
    Route::get('login/acl/callback', [LoginController::class, 'handleProviderCallback']);
});

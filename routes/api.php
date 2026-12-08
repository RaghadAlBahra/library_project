<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('verifyOtp', [AuthController::class, 'verifyOtp']);
    Route::post('resendOtp', [AuthController::class, 'resendOtp']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgotPassword', [AuthController::class, 'forgotPassword']);
    Route::post('resetPassword', [AuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('profile', [AuthController::class, 'profile']);
        Route::put('profile', [AuthController::class, 'updateProfile']);
        Route::delete('logout', [AuthController::class, 'logout']);
    });
});


Route::get('categories',[CategoryController::class,'index']);
Route::get('books',[BookController::class,'index']);
Route::get('books/{book}',[BookController::class,'show']);

Route::middleware('auth:sanctum')->group(function(){
Route::get('favorites',[FavoriteController::class,'index']);
Route::get('favorites/toggle',[FavoriteController::class,'toggle']);

Route::get('cart',[CartController::class,'index']);
Route::post('cart',[CartController::class,'store']);
Route::put('cart/{cartItem}',[CartController::class,'update']);
Route::delete('cart/{cartItem}',[CartController::class,'destroy']);

Route::get('orders',[OrderController::class,'index']);
Route::get('orders/{orders}',[OrderController::class,'show']);
Route::post('orders/checkout',[OrderController::class,'checkout']);
// Route::put('orders/{orders}/checkout',[OrderController::class,'updateStatus']);

Route::get('notifications',[NotificationController::class,'index']);
Route::put('notifications/{appNotification}/read',[NotificationController::class,'markAsRead']);
Route::post('notifications/readAll',[NotificationController::class,'markAllAsRead']);


});



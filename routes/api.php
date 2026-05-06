<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// webhook
Route::post('/payments/webhook', [PaymentController::class, 'handleWebhook']);

// public
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/hotels', [HotelController::class, 'search']);
Route::get('/hotels/{id}', [HotelController::class, 'findById']);
Route::get('/hotels/{hotelId}/rooms', [RoomController::class, 'findAllbyHotelId']);
Route::get('/hotels/{hotelId}/rooms/{roomId}', [RoomController::class, 'findbyId']);
Route::get('/hotels/{hotelId}/reviews', [ReviewController::class, 'findByHotelId']);

// logged in user
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [UserController::class, 'findMe']);
    Route::put('/user', [UserController::class, 'updateMe']);
    Route::get('/bookings', [BookingController::class, 'findAll']);
    Route::get('/bookings/{id}', [BookingController::class, 'findById']);
    Route::put('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
    Route::get('/bookings/{bookingId}/payment', [PaymentController::class, 'findByBookingId']);
});

Route::middleware(['auth:sanctum', 'role:customer'])->group(function () {
    Route::post('/bookings', [BookingController::class, 'create']);

    Route::post('/hotels/{hotelId}/reviews', [ReviewController::class, 'create']);
    Route::put('/reviews/{id}', [ReviewController::class, 'update']);
});

// admin only
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/users/{id}', [UserController::class, 'findById']);
    Route::put('/users/{id}', [UserController::class, 'adminUpdate']);
    Route::put('/users/{id}/toggle-active', [UserController::class, 'toggleActive']);

    Route::put('/hotels/{id}/status', [HotelController::class, 'updateStatus']);
});

// owner only
Route::middleware(['auth:sanctum', 'role:owner'])->group(function () {
    Route::post('/hotels', [HotelController::class, 'create']);
    Route::get('/owner/hotels', [HotelController::class, 'myHotels']);
    Route::get('/owner/hotels/{hotelId}/bookings', [BookingController::class, 'findAllByHotelId']);

    Route::post('/hotels/{hotelId}/rooms', [RoomController::class, 'create']);
    Route::put('/hotels/{hotelId}/rooms/{roomId}', [RoomController::class, 'update']);
    Route::delete('/hotels/{hotelId}/rooms/{roomId}', [RoomController::class, 'delete']);

    Route::post('/hotels/{id}/images', [HotelController::class, 'uploadImage']);
    Route::delete('/hotels/{id}/images/{imageId}', [HotelController::class, 'deleteImage']);
    Route::post('/hotels/{hotelId}/rooms/{roomId}/images', [RoomController::class, 'uploadImage']);
    Route::delete('/hotels/{hotelId}/rooms/{roomId}/images/{imageId}', [RoomController::class, 'deleteImage']);
});

// owner and admin
Route::middleware(['auth:sanctum', 'role:owner,admin'])->group(function () {
    Route::put('/hotels/{id}', [HotelController::class, 'update']);
    Route::delete('/hotels/{id}', [HotelController::class, 'delete']);
});

// admin and customer
Route::middleware(['auth:sanctum', 'role:customer,admin'])->group(function () {
    Route::delete('/reviews/{id}', [ReviewController::class, 'delete']);
});

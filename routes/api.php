<?php

use Illuminate\Http\Request;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
Route::post('/register',[AuthController::class,'register']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/login',[AuthController::class,'login']);
Route::middleware('auth:sanctum')->post('/logout',[AuthController::class,'logout']);



// مسارات عامة للكتب
Route::get('/books', [BookController::class, 'index']);
Route::get('/books/{book}', [BookController::class, 'show']);
Route::get('/categories/{categoryId}/books', [BookController::class, 'index']);


// مسارات إدارة الكتب للأدمن فقط
Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::post('/books', [BookController::class, 'store']);
    Route::put('/books/{book}', [BookController::class, 'update']);
    Route::patch('/books/{book}', [BookController::class, 'update']);
    Route::delete('/books/{book}', [BookController::class, 'destroy']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile',[AuthController::class,'user']);
});

    // تغيير حالة الطلب (خصم المخزون عند shipped) للأدمن
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])
        ->middleware('admin'); // تأكد من تطابق اسم alias الميدلوير لديك في bootstrap/app.php
    // تقارير الإدارة والمخزون
    Route::get('/reports/orders-summary', [ReportController::class, 'ordersSummary']);
    Route::get('/reports/top-borrowed-books', [ReportController::class, 'topBorrowedBooks']);
    Route::get('/reports/low-stock', [ReportController::class, 'lowStock']);
    Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel']);
    Route::get('/my-orders', [OrderController::class, 'myOrders']);
        });
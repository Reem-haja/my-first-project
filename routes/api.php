<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// مسارات المصادقة العامة
Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/login', [AuthController::class, 'login']);

// مسارات عامة للكتب والتصنيفات
Route::get('/books', [BookController::class, 'index']);
Route::get('/books/{book}', [BookController::class, 'show']);
Route::get('/categories/{categoryId}/books', [BookController::class, 'byCategory']);

// مسارات المستخدم المسجل (مستعير أو أدمن)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/profile', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // إدارة طلبات المستخدم الحالي
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/my-orders', [OrderController::class, 'myOrders']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel']);
});

// مسارات الإدارة (الأدمن فقط)
Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    // إدارة الكتب
    Route::post('/books', [BookController::class, 'store']);
    Route::put('/books/{book}', [BookController::class, 'update']);
    Route::patch('/books/{book}', [BookController::class, 'update']);
    Route::delete('/books/{book}', [BookController::class, 'destroy']);

    // إدارة جميع الطلبات والحالة والدفع
    Route::get('/orders', [OrderController::class, 'index']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::patch('/orders/{order}/payment-status', [OrderController::class, 'updatePaymentStatus']);

    // التقارير الإدارية
    Route::get('/reports/orders-summary', [ReportController::class, 'ordersSummary']);
    Route::get('/reports/top-borrowed-books', [ReportController::class, 'topBorrowedBooks']);
    Route::get('/reports/low-stock', [ReportController::class, 'lowStock']);
});
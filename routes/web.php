<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController; // Add this line

// Dashboard Page - Now routes through the Controller
Route::get('/', [DashboardController::class, 'index']);

Route::post('/store-entry', [DashboardController::class, 'store']);

// Directory Pages & APIs
Route::get('/directory', [DashboardController::class, 'directoryIndex']);
Route::get('/api/players/{id}/details', [DashboardController::class, 'playerDetails']);
Route::post('/settle-debt', [DashboardController::class, 'settleDebt']);

Route::get('/history', [DashboardController::class, 'historyIndex']);

Route::get('/player-profile', [DashboardController::class, 'playerProfile']);

// Player Search Route for Autocomplete
Route::get('/players/search', [DashboardController::class, 'searchPlayers']);

Route::post('/players/opening-debt', [DashboardController::class, 'addOpeningDebt']);
Route::post('/settings/reset-time', [DashboardController::class, 'updateResetTime']);

// Transaction edit and delete routes
Route::put('/transactions/{id}', [DashboardController::class, 'updateTransaction']);
Route::delete('/transactions/{id}', [DashboardController::class, 'deleteTransaction']);

Route::get('/history', [DashboardController::class, 'historyIndex']);
Route::get('/history/download', [DashboardController::class, 'downloadHistory']);

// Bookings management routes
Route::get('/bookings', [DashboardController::class, 'bookingsIndex']);
Route::post('/bookings', [DashboardController::class, 'storeBooking']);
Route::put('/bookings/{id}', [DashboardController::class, 'updateBooking']);
Route::delete('/bookings/{id}', [DashboardController::class, 'deleteBooking']);
Route::post('/bookings/apply-today', [DashboardController::class, 'applyTodayBookings']);
Route::post('/bookings/{id}/apply', [DashboardController::class, 'applySingleBooking']);
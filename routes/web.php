<?php

use App\Http\Controllers\BulkSmsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BulkSmsController::class, 'index'])->name('sms.dashboard');
Route::post('/messages', [BulkSmsController::class, 'store'])->name('sms.send');

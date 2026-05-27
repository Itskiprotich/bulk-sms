<?php

use App\Http\Controllers\AfricasTalkingSmsController;
use App\Http\Controllers\BulkSmsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BulkSmsController::class, 'index'])->name('sms.dashboard');
Route::post('/messages', [BulkSmsController::class, 'store'])->name('sms.send');
Route::get('/africastalking', [AfricasTalkingSmsController::class, 'index'])->name('africastalking.dashboard');
Route::post('/africastalking/messages', [AfricasTalkingSmsController::class, 'store'])->name('africastalking.send');

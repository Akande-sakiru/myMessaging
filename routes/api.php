<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GroupAndContactController;
use App\Http\Controllers\MessageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
Route::post('/resend-verification-code', [AuthController::class, 'resendVerificationCode']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/resend-password-reset', [AuthController::class, 'resendPasswordResetCode']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/create-group', [GroupAndContactController::class, 'createGroup']);
    Route::get('/groups', [GroupAndContactController::class, 'getAllGroup']);
    Route::post('/import-contacts', [GroupAndContactController::class, 'import']);
    Route::get('/contacts', [GroupAndContactController::class, 'getAllContacts']);
    Route::get('/contacts/{groupId}', [GroupAndContactController::class, 'getContactsByGroup']);
    Route::get('/contacts/ten/{groupId}', [GroupAndContactController::class, 'getContactsByGroupTen']);
    Route::post('/add-single-contact', [GroupAndContactController::class, 'addSingleContact']);
    Route::post('/add-bulk-contact', [GroupAndContactController::class, 'addBulkContacts']);
    Route::post('/messages/send', [MessageController::class, 'sendMessage']);
});

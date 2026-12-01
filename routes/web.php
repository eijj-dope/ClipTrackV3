<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClosureController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\StaffController;
use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\RequireLogin;
use Illuminate\Support\Facades\Route;

// The website itself (landing page, booking form, staff dashboard)
Route::get('/', fn () => view('app'));
// The link in the "how did we do?" email opens the same page; the page then shows the feedback form
Route::get('/feedback/{token}', fn () => view('app'))->where('token', '[A-Za-z0-9]{40}');
// The link in the "forgot password" email opens the same page; the page then shows the new-password form
Route::get('/reset-password/{token}', fn () => view('app'))->where('token', '[A-Za-z0-9]{40}');

// Backend API.  To add a feature: make a controller, then add its routes below.
Route::prefix('api')->group(function () {

    Route::get('/health', fn () => response()->json(['ok' => true, 'app' => 'ClipTrack']));
    Route::get('/csrf', fn () => response()->json(['csrfToken' => csrf_token()]));

    // Public (no login): the landing page and booking form use these
    Route::get('/services', [ServiceController::class, 'index']);
    Route::get('/staff', [StaffController::class, 'index']);
    Route::get('/closures', [ClosureController::class, 'index']);
    Route::get('/site', [SiteController::class, 'show']);
    Route::get('/gallery', [GalleryController::class, 'index']);
    Route::get('/gallery/{id}/image', [GalleryController::class, 'image'])->whereNumber('id');
    Route::get('/feedback/public', [FeedbackController::class, 'publicList']);
    Route::get('/feedback/{token}', [FeedbackController::class, 'show'])->where('token', '[A-Za-z0-9]{40}');
    Route::post('/feedback/{token}', [FeedbackController::class, 'submit'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:20,1');
    Route::get('/slots', [AppointmentController::class, 'slots']);
    Route::get('/next-open', [AppointmentController::class, 'nextOpen']);
    Route::post('/appointments/public', [AppointmentController::class, 'storePublic'])->middleware('throttle:20,1');

    // Login
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/auth/face', [AuthController::class, 'faceVerify'])->middleware('throttle:30,1');
    Route::post('/auth/id', [AuthController::class, 'idVerify'])->middleware('throttle:30,1');
    Route::post('/auth/forgot', [AuthController::class, 'forgot'])->middleware('throttle:5,1');
    Route::get('/auth/reset/{token}', [AuthController::class, 'resetCheck'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:20,1');
    Route::post('/auth/reset', [AuthController::class, 'reset'])->middleware('throttle:10,1');
    Route::post('/auth/cancel', [AuthController::class, 'cancelPending']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Staff and admin
    Route::middleware(RequireLogin::class)->group(function () {
        Route::post('/auth/password', [AuthController::class, 'changePassword']);
        Route::post('/auth/email', [AuthController::class, 'changeEmail']);
        Route::get('/analytics', [AnalyticsController::class, 'summary']);
        Route::get('/analytics/export', [AnalyticsController::class, 'export']);
        Route::get('/security', [SecurityController::class, 'status']);
        Route::post('/security/enroll', [SecurityController::class, 'enroll'])->middleware('throttle:20,1');
        Route::post('/security/remove', [SecurityController::class, 'destroy']);
        Route::get('/security/id-image', [SecurityController::class, 'idImage']);
        Route::get('/appointments', [AppointmentController::class, 'index']);
        Route::post('/appointments/walk-in', [AppointmentController::class, 'storeWalkIn']);
        Route::patch('/appointments/{id}/status', [AppointmentController::class, 'updateStatus']);
        Route::patch('/appointments/{id}/deposit', [AppointmentController::class, 'deposit']);
        Route::patch('/appointments/{id}/refund', [AppointmentController::class, 'refund']);
        Route::patch('/appointments/{id}/reschedule', [AppointmentController::class, 'reschedule']);
        Route::get('/clients', [ClientController::class, 'index']);
        Route::get('/clients/{id}/history', [ClientController::class, 'history']);
    });

    // Admin only
    Route::middleware(AdminOnly::class)->group(function () {
        Route::post('/services', [ServiceController::class, 'store']);
        Route::put('/services/{id}', [ServiceController::class, 'update']);
        Route::delete('/services/{id}', [ServiceController::class, 'destroy']);
        Route::put('/staff/{id}', [StaffController::class, 'update'])->whereNumber('id');
        Route::get('/staff/absences', [StaffController::class, 'absences']);
        Route::post('/staff/{id}/absences', [StaffController::class, 'addAbsence'])->whereNumber('id');
        Route::delete('/staff/absences/{id}', [StaffController::class, 'removeAbsence'])->whereNumber('id');
        Route::post('/closures', [ClosureController::class, 'store']);
        Route::delete('/closures/{id}', [ClosureController::class, 'destroy'])->whereNumber('id');
        Route::put('/site', [SiteController::class, 'update']);
        Route::delete('/site', [SiteController::class, 'reset']);
        Route::get('/gallery/admin', [GalleryController::class, 'adminIndex']);
        Route::post('/gallery', [GalleryController::class, 'store']);
        Route::post('/gallery/reorder', [GalleryController::class, 'reorder']);
        Route::put('/gallery/{id}', [GalleryController::class, 'update'])->whereNumber('id');
        Route::delete('/gallery/{id}', [GalleryController::class, 'destroy'])->whereNumber('id');
        Route::get('/feedback/manage', [FeedbackController::class, 'manage']);
        Route::post('/feedback/manage/{id}/hide', [FeedbackController::class, 'hide'])->whereNumber('id');
        Route::post('/feedback/manage/{id}/restore', [FeedbackController::class, 'restore'])->whereNumber('id');
        Route::delete('/feedback/manage/{id}', [FeedbackController::class, 'destroy'])->whereNumber('id');
        Route::get('/security/accounts', [SecurityController::class, 'accounts']);
        Route::delete('/security/{id}', [SecurityController::class, 'reset'])->whereNumber('id');
        Route::get('/audit', [AuditController::class, 'index']);
        Route::get('/audit/search', [AuditController::class, 'search']);
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/test', [NotificationController::class, 'test']);
    });

    // Coming in later sprints:
    // Route::...  billing (Module 8), feedback (Module 9), analytics (Module 10)
});

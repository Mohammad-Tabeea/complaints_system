<?php

use App\Http\Controllers\PermissionController;
use App\Services\ComplaintStatusService;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ComplaintViewController;
use App\Http\Controllers\ComplaintStatusController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ComplaintVersionController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\ComplaintHistoryController;
use App\Http\Controllers\ComplaintEmployeeController;
use App\Http\Controllers\SystemAuditReportController;




Route::post('register', [AuthController::class, 'register']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']); // يرسل OTP
Route::post('/verifyOtp_passowrd', [AuthController::class, 'verifyOtp_passowrd']);           // يتحقق من صحة OTP
Route::post('/reset-password', [AuthController::class, 'resetPassword']);   // يعيد ضبط الباسورد


Route::middleware('auth:sanctum')->post('/verify-otp', [AuthController::class, 'verifyOtp']);





Route::post('/admin/login', [AdminController::class, 'login']);
Route::middleware('auth:sanctum')->post('/admin/logout', [AdminController::class, 'logout']);



Route::middleware('auth:sanctum')->post('/employees/register', [EmployeeController::class, 'register']);


Route::middleware(['auth:sanctum', 'admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('roles', [RoleController::class, 'index']);
        Route::post('roles', [RoleController::class, 'store']);
        Route::get('roles/{id}', [RoleController::class, 'show']);
        Route::put('roles/{id}', [RoleController::class, 'update']);
        Route::delete('roles/{id}', [RoleController::class, 'destroy']);
        Route::post('/roles/{roleId}/permissions', [RoleController::class, 'assignPermissions']);
        Route::get('/permissions', [PermissionController::class, 'index']);
        Route::get('/complaints', [ComplaintController::class, 'index']);
        Route::get('/users/by-role', [UserController::class, 'getUsersByRole']);

        Route::get('/complaints/{complaintId}/history', [ComplaintController::class, 'getComplaintHistory']);
        Route::get('/complaints/history/all', [ComplaintController::class, 'getAllComplaintsHistory']);
        Route::get(
            '/complaints/{complaintId}/history/download/{type}',
            [ComplaintController::class, 'downloadComplaintHistory']
        );



    });



Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('complaints', [ComplaintController::class, 'store']);
    Route::get('/view_complaints', [ComplaintEmployeeController::class, 'index']);
    //   Route::patch('complaints/{id}', [ComplaintController::class, 'update']); // optional
    Route::post('complaints/{complaintId}/attachments', [ComplaintController::class, 'addAttachments']);
    Route::put('/complaints/{complaintId}', [ComplaintController::class, 'updateComplaint']);
    Route::delete('complaints/{id}/attachments/{attachmentId}', [ComplaintController::class, 'deleteAttachment']);
    Route::post(
        '/complaints/{complaintId}/release-lock',
        [ComplaintEmployeeController::class, 'releaseLock']
    );
    Route::post(
        '/complaints/{complaintId}/request-more-details',
        [ComplaintEmployeeController::class, 'requestMoreDetails']
    );
});
// routes/api.php أو web.php
Route::post('complaints/{complaint}/attachments', [ComplaintController::class, 'addAttachments'])
    ->middleware(['auth:sanctum', 'verified']);





Route::post('/complaints/{complaintId}/status', [ComplaintEmployeeController::class, 'updateStatus'])
    ->withoutMiddleware(['verified']);


//Route::post('/complaints/{complaintId}/status', [ComplaintController::class, 'updateStatus']);

Route::middleware(['auth:sanctum'])->group(function () {
});
Route::get('/complaints/{complaintId}', [ComplaintEmployeeController::class, 'showComplaint']);

Route::post('/fcm/token', [NotificationController::class, 'store']);



// Route::get('/complaints/{complaintId}/versions', [ComplaintVersionController::class, 'index']);
// Route::get('/complaints/{complaintId}/versions/{versionNumber}', [ComplaintVersionController::class, 'show']);
// Route::post('/complaints/{complaintId}/versions', [ComplaintVersionController::class, 'createVersion']);
// Route::post('/complaints/{complaintId}/versions/{versionNumber}/restore', [ComplaintVersionController::class, 'restore']);

// routes/web.php

Route::middleware(['auth:sanctum', 'admin'])->get('/backup-database', [DatabaseBackupController::class, 'backup'])->name('backup.database');




Route::prefix('audit-reports')->group(function () {
    Route::get('/daily', [SystemAuditReportController::class, 'daily']);
    Route::get('/weekly', [SystemAuditReportController::class, 'weekly']);
    Route::get('/monthly', [SystemAuditReportController::class, 'monthly']);
});



Route::get('/complaints/{complaintId}/history', [ComplaintHistoryController::class, 'show']);



Route::middleware(['auth:sanctum'])->get(
    '/complaints/by-role',
    [AdminController::class, 'getComplaintsByRole']
);
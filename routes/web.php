<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Dean\DashboardController as DeanDashboardController;
use App\Http\Controllers\Faculty\DashboardController as FacultyDashboardController;
use App\Http\Controllers\Faculty\GradeSheetController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::middleware('role:admin,dean,faculty,student')->post('/password/change', [AuthController::class, 'changePassword'])->name('password.change');

Route::get('/test-db', function () {
    $driver = DB::connection()->getDriverName();
    return response("Successfully connected to {$driver} database!", 200)
        ->header('Content-Type', 'text/plain');
})->name('test_db');

Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/archive', [AdminDashboardController::class, 'archive'])->name('archive');
    Route::get('/archive/export', [AdminDashboardController::class, 'exportArchiveExcel'])->name('archive.export');
    Route::post('/users', [AdminDashboardController::class, 'createUser'])->name('users.store');
    Route::post('/users/{user}/toggle', [AdminDashboardController::class, 'toggleUser'])->name('users.toggle');
    Route::post('/users/{user}/role', [AdminDashboardController::class, 'changeRole'])->name('users.role');
    Route::post('/periods', [AdminDashboardController::class, 'addPeriod'])->name('periods.store');
    Route::post('/periods/current', [AdminDashboardController::class, 'setCurrentPeriod'])->name('periods.switch');
    Route::post('/periods/{period}/current', [AdminDashboardController::class, 'setCurrentPeriod'])->name('periods.current');
    Route::post('/assignments', [AdminDashboardController::class, 'assignCourse'])->name('assignments.store');
    Route::delete('/assignments/{assignment}', [AdminDashboardController::class, 'deleteAssignment'])->name('assignments.destroy');
    Route::post('/enrollments', [AdminDashboardController::class, 'enrollStudent'])->name('enrollments.store');
    Route::post('/complaints/{gradeRequest}/resolve', [AdminDashboardController::class, 'resolveComplaint'])->name('complaints.resolve');
    Route::post('/edit-requests/{editRequest}/resolve', [AdminDashboardController::class, 'resolveEditRequest'])->name('edit_requests.resolve');
    Route::post('/grades/{grade}/reopen', [AdminDashboardController::class, 'reopenGrade'])->name('grades.reopen');
});

Route::middleware('role:dean')->prefix('dean')->name('dean.')->group(function () {
    Route::get('/', [DeanDashboardController::class, 'index'])->name('dashboard');
    Route::post('/grades/{grade}/review', [DeanDashboardController::class, 'reviewGrade'])->name('grades.review');
    Route::post('/requests/{gradeRequest}/resolve', [DeanDashboardController::class, 'resolveRequest'])->name('requests.resolve');
    Route::post('/edit-requests/{editRequest}/resolve', [DeanDashboardController::class, 'resolveEditRequest'])->name('edit_requests.resolve');
});

Route::middleware('role:faculty')->prefix('faculty')->name('faculty.')->group(function () {
    Route::get('/', [FacultyDashboardController::class, 'index'])->name('dashboard');
    Route::get('/archive', [FacultyDashboardController::class, 'archive'])->name('archive');
    Route::post('/grades/{grade}/submit', [FacultyDashboardController::class, 'submitGrade'])->name('grades.submit');
    Route::post('/grades/{grade}/request-edit', [FacultyDashboardController::class, 'requestEdit'])->name('grades.request_edit');

    Route::get('/grade-entry', [GradeSheetController::class, 'index'])->name('grade_entry');
    Route::post('/grade-sheet/components', [GradeSheetController::class, 'saveComponents'])->name('grade_sheet.components');
    Route::post('/grade-sheet/save', [GradeSheetController::class, 'saveSheet'])->name('grade_sheet.save');
    Route::get('/grade-sheet/export', [GradeSheetController::class, 'exportExcel'])->name('grade_sheet.export');
    Route::delete('/grades/{grade}', [GradeSheetController::class, 'deleteGrade'])->name('grades.destroy');

    Route::post('/students', [GradeSheetController::class, 'saveStudent'])->name('students.save');
    Route::post('/students/enroll', [GradeSheetController::class, 'enrollExisting'])->name('students.enroll');
    Route::delete('/students/{student}/unenroll', [GradeSheetController::class, 'unenrollStudent'])->name('students.unenroll');
});

Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
    Route::get('/', [StudentDashboardController::class, 'index'])->name('dashboard');
    Route::post('/requests', [StudentDashboardController::class, 'storeRequest'])->name('requests.store');
});

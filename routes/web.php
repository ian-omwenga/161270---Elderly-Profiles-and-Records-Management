<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ElderProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\SentimentAnalysisController;
use App\Http\Controllers\CaregiverDashboardController;
use App\Http\Controllers\AdminDashboardController;

/* Authentication routes */
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

/* Elder profile photo streaming endpoint */
Route::get('/elder/{elder}/photo', [ElderProfileController::class, 'photo'])->name('elder.photo');

/* Authenticated application routes */
Route::middleware('auth')->group(function () {

    /* Family dashboard */
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /* Caregiver dashboard */
    Route::get('/caregiver/dashboard', [CaregiverDashboardController::class, 'index'])->name('caregiver.dashboard');

    /* Admin dashboard and user/profile management */
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::patch('/admin/users/{user}/role', [AdminDashboardController::class, 'updateUserRole'])->name('admin.users.role');
    Route::put('/admin/users/{user}', [AdminDashboardController::class, 'updateUser'])->name('admin.users.update');
    Route::delete('/admin/users/{user}', [AdminDashboardController::class, 'deleteUser'])->name('admin.users.delete');
    Route::put('/admin/elders/{elder}/minor', [AdminDashboardController::class, 'updateElderMinor'])->name('admin.elders.updateMinor');
    Route::delete('/admin/elders/{elder}', [AdminDashboardController::class, 'deleteElder'])->name('admin.elders.delete');

    /* Elder profiles */
    Route::get('/elder/create', [ElderProfileController::class, 'create'])->name('elder.create');
    Route::post('/elder', [ElderProfileController::class, 'store'])->name('elder.store');
    Route::get('/elder/{elder}', [ElderProfileController::class, 'show'])->name('elder.show');
    Route::get('/elder/{elder}/edit', [ElderProfileController::class, 'edit'])->name('elder.profile.edit');
    Route::put('/elder/{elder}', [ElderProfileController::class, 'update'])->name('elder.profile.update');

    /* Caregiver visit logging */
    Route::get('/elder/{elder}/visits', [VisitController::class, 'index'])->name('visits.index');
    Route::get('/elder/{elder}/visits/create', [VisitController::class, 'create'])->name('visits.create');
    Route::post('/elder/{elder}/visits', [VisitController::class, 'store'])->name('visits.store');

    /* Alerts */
    Route::patch('/alerts/{alert}/read', [AlertController::class, 'markAsRead'])->name('alerts.read');

    /* Sentiment analysis */
    Route::get('/sentiment-analysis', [SentimentAnalysisController::class, 'index'])->name('sentiment.index');
    Route::get('/sentiment-analysis/export', [SentimentAnalysisController::class, 'export'])->name('sentiment.export');
});

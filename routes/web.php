<?php

use App\Http\Controllers\Web\DisasterAlertController;
use App\Http\Controllers\Web\DisasterReportController;
use App\Http\Controllers\Web\EarlyWarningRegionController;
use App\Http\Controllers\Web\EmergencyContactController;
use App\Http\Controllers\Web\EvacuationCandidateReviewController;
use App\Http\Controllers\Web\EvacuationPostController;
use App\Http\Controllers\Web\EvacuationPostManagementController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\LoginController;
use App\Http\Controllers\Web\MyDisasterReportsController;
use App\Http\Controllers\Web\NewsEducationController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\OperationalDashboardController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\ProvinceBoundaryController;
use App\Http\Controllers\Web\RegistrationController;
use App\Http\Controllers\Web\RiskMapController;
use App\Http\Controllers\Web\SosController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if ($request->user() !== null) {
        return redirect()->route('home');
    }

    return view('welcome');
})->name('landing');

Route::view('/demo', 'demo')->name('demo.index');

Route::view('/bantuan', 'public-help')->name('help.index');

Route::get('/tentang', function (Request $request) {
    return view($request->user() === null ? 'public-about' : 'about.index');
})->name('about.index');

Route::get('/berita-edukasi', [NewsEducationController::class, 'index'])
    ->name('news-education.index');
Route::get('/berita-edukasi/{source}/{item}', [NewsEducationController::class, 'show'])
    ->whereIn('source', ['bnpb', 'bmkg', 'local'])
    ->where('item', '[A-Za-z0-9._-]+')
    ->name('news-education.show');

Route::get('/peringatan-bencana', [DisasterAlertController::class, 'index'])
    ->name('disaster-alerts.index');
Route::get('/peringatan-bencana/berita/{slug}', [DisasterAlertController::class, 'showNews'])
    ->where('slug', '[A-Za-z0-9._-]+')
    ->name('disaster-alerts.news.show');

Route::get('/tempat-evakuasi', [EvacuationPostController::class, 'index'])
    ->name('evacuation-posts.index');
Route::get('/tempat-evakuasi/{evacuationPost}', [EvacuationPostController::class, 'show'])
    ->whereNumber('evacuationPost')
    ->name('evacuation-posts.show');

Route::get('/kontak-darurat', [EmergencyContactController::class, 'index'])
    ->name('emergency-contacts.index');

Route::get('/peta-risiko', [RiskMapController::class, 'index'])
    ->name('risk-map.index');
Route::get('/peta-risiko/batas-provinsi', [ProvinceBoundaryController::class, 'show'])
    ->name('risk-map.provinces');

Route::get('/home', [HomeController::class, 'index'])
    ->middleware('auth')
    ->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard-operasional', [OperationalDashboardController::class, 'index'])
        ->middleware('operational-dashboard')
        ->name('operational.dashboard');
    Route::get('/dashboard-operasional/peringatan-wilayah', [EarlyWarningRegionController::class, 'index'])
        ->middleware('admin')
        ->name('operational.warning-regions.index');
    Route::middleware('admin')->prefix('/dashboard-operasional/tempat-evakuasi')->name('operational.evacuation-posts.')->group(function (): void {
        Route::get('/', [EvacuationPostManagementController::class, 'index'])->name('index');
        Route::get('/buat', [EvacuationPostManagementController::class, 'create'])->name('create');
        Route::post('/', [EvacuationPostManagementController::class, 'store'])->name('store');
        Route::get('/{evacuationPost}/edit', [EvacuationPostManagementController::class, 'edit'])->whereNumber('evacuationPost')->name('edit');
        Route::post('/{evacuationPost}/proposal', [EvacuationPostManagementController::class, 'proposalStore'])->whereNumber('evacuationPost')->name('proposal');
        Route::patch('/{evacuationPost}/status', [EvacuationPostManagementController::class, 'updateOperationalStatus'])->whereNumber('evacuationPost')->name('status');
        Route::patch('/{evacuationPost}/occupancy', [EvacuationPostManagementController::class, 'updateOperationalOccupancy'])->whereNumber('evacuationPost')->name('occupancy');
        Route::get('/{evacuationPost}/history', [EvacuationPostManagementController::class, 'operationalHistory'])->whereNumber('evacuationPost')->name('history');
        Route::patch('/{evacuationPost}', [EvacuationPostManagementController::class, 'update'])->whereNumber('evacuationPost')->name('update');
    });
    Route::middleware('admin')->prefix('/dashboard-operasional/kandidat-evakuasi')->name('operational.evacuation-candidates.')->group(function (): void {
        Route::get('/', [EvacuationCandidateReviewController::class, 'index'])->name('index');
        Route::get('/{candidate}', [EvacuationCandidateReviewController::class, 'show'])->whereNumber('candidate')->name('show');
        Route::post('/{candidate}/verify-coordinates', [EvacuationCandidateReviewController::class, 'verifyCoordinates'])->whereNumber('candidate')->name('verify-coordinates');
        Route::post('/{candidate}/approve', [EvacuationCandidateReviewController::class, 'approve'])->whereNumber('candidate')->name('approve');
        Route::post('/{candidate}/decision', [EvacuationCandidateReviewController::class, 'decide'])->whereNumber('candidate')->name('decision');
        Route::get('/{candidate}/resubmit', [EvacuationPostManagementController::class, 'resubmissionForm'])->whereNumber('candidate')->name('resubmit-form');
        Route::post('/{candidate}/resubmit', [EvacuationPostManagementController::class, 'resubmit'])->whereNumber('candidate')->name('resubmit');
        Route::get('/{candidate}/proposal-resubmit', [EvacuationPostManagementController::class, 'proposalResubmissionForm'])->whereNumber('candidate')->name('proposal-resubmit-form');
        Route::post('/{candidate}/proposal-resubmit', [EvacuationPostManagementController::class, 'proposalResubmit'])->whereNumber('candidate')->name('proposal-resubmit');
    });
    Route::post('/dashboard-operasional/peringatan/{earlyWarning}/wilayah', [EarlyWarningRegionController::class, 'store'])
        ->whereNumber('earlyWarning')
        ->middleware('admin')
        ->name('operational.warning-regions.store');
    Route::delete('/dashboard-operasional/peringatan/{earlyWarning}/wilayah/{districtCode}', [EarlyWarningRegionController::class, 'destroy'])
        ->whereNumber('earlyWarning')
        ->where('districtCode', '[A-Za-z0-9._-]+')
        ->middleware('admin')
        ->name('operational.warning-regions.destroy');
    Route::patch('/dashboard-operasional/reports/{reportId}/verification', [OperationalDashboardController::class, 'verifyReport'])
        ->whereNumber('reportId')->middleware('admin')->name('operational.reports.verify');
    Route::patch('/dashboard-operasional/reports/{reportId}/assignment', [OperationalDashboardController::class, 'assignReport'])
        ->whereNumber('reportId')->middleware('admin')->name('operational.reports.assign');
    Route::patch('/dashboard-operasional/reports/{reportId}/handling', [OperationalDashboardController::class, 'updateReportHandling'])
        ->whereNumber('reportId')->middleware('officer')->name('operational.reports.handling');
    Route::patch('/dashboard-operasional/sos/{sosId}', [OperationalDashboardController::class, 'updateSos'])
        ->whereNumber('sosId')->middleware('admin')->name('operational.sos.update');
    Route::patch('/dashboard-operasional/users/{userId}/access', [OperationalDashboardController::class, 'updateUserAccess'])
        ->whereNumber('userId')->middleware('admin')->name('operational.users.access');
    Route::patch('/dashboard-operasional/field/sos/{sosId}', [OperationalDashboardController::class, 'updateFieldSos'])
        ->whereNumber('sosId')->middleware('officer')->name('operational.sos.progress');

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::get('/notifications/recent', [NotificationController::class, 'recent'])
        ->name('notifications.recent');
    Route::post('/notifications/test', [NotificationController::class, 'sendTest'])
        ->middleware('admin')
        ->name('notifications.test');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->whereNumber('notification')
        ->name('notifications.read');

    Route::get('/sos', [SosController::class, 'create'])->name('sos.create');
    Route::post('/sos/confirm', [SosController::class, 'confirmSelection'])
        ->name('sos.confirm-selection');
    Route::get('/sos/confirm', [SosController::class, 'confirm'])
        ->name('sos.confirm');
    Route::post('/sos', [SosController::class, 'store'])->name('sos.store');
    Route::get('/sos/{sosRequestId}/sent', [SosController::class, 'sent'])
        ->whereNumber('sosRequestId')
        ->name('sos.sent');
    Route::get('/sos/{sosRequestId}/status', [SosController::class, 'status'])
        ->whereNumber('sosRequestId')
        ->name('sos.status');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::get('/reports', [MyDisasterReportsController::class, 'index'])
        ->name('reports.index');

    Route::get('/reports/create', [DisasterReportController::class, 'create'])
        ->name('reports.create');

    Route::get('/reports/{reportId}', [MyDisasterReportsController::class, 'show'])
        ->whereNumber('reportId')
        ->name('reports.show');

    Route::post('/reports', [DisasterReportController::class, 'store'])
        ->name('reports.store');
});

Route::get('/register', [RegistrationController::class, 'create'])
    ->name('register');

Route::post('/register', [RegistrationController::class, 'store'])
    ->name('register.store');

Route::get('/login', [LoginController::class, 'create'])
    ->name('login');

Route::post('/login', [LoginController::class, 'store'])
    ->name('login.store');

Route::post('/logout', [LoginController::class, 'destroy'])
    ->name('logout');

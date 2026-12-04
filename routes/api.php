
<?php

use App\Http\Controllers\Api\AdminEarlyWarningController;
use App\Http\Controllers\Api\AdminEvacuationPostController;
use App\Http\Controllers\Api\AdminOperationsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DisasterReportController;
use App\Http\Controllers\Api\EarlyWarningController;
use App\Http\Controllers\Api\EmergencyContactController;
use App\Http\Controllers\Api\EvacuationPostController;
use App\Http\Controllers\Api\EvacuationPostOperationsController;
use App\Http\Controllers\Api\FieldTaskController;
use App\Http\Controllers\Api\InaRiskLayerController;
use App\Http\Controllers\Api\IrbiDistrictMapController;
use App\Http\Controllers\Api\LocationAnalysisController;
use App\Http\Controllers\Api\MobileContentController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReverseGeocodingController;
use App\Http\Controllers\Api\RiskMapConfigurationController;
use App\Http\Controllers\Api\SosRequestController;
use App\Http\Controllers\Web\EvacuationCandidateReviewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/mobile/news', [MobileContentController::class, 'news'])->name('mobile.news.index');
    Route::get('/mobile/news/{source}/{item}', [MobileContentController::class, 'newsDetail'])
        ->where('source', 'bnpb|bmkg|local')
        ->where('item', '[A-Za-z0-9-]+')
        ->name('mobile.news.show');
    Route::get('/mobile/warnings', [MobileContentController::class, 'warnings'])->name('mobile.warnings.index');
    Route::get('/news', [NewsController::class, 'index'])->name('news.index');
    Route::get('/news/{slug}', [NewsController::class, 'show'])
        ->where('slug', '[A-Za-z0-9-]+')
        ->name('news.show');
    Route::get('/warnings', [EarlyWarningController::class, 'index'])->name('warnings.index');
    Route::get('/warnings/{id}', [EarlyWarningController::class, 'show'])
        ->whereNumber('id')
        ->name('warnings.show');
    Route::get('/emergency-contacts', [EmergencyContactController::class, 'index'])
        ->name('emergency-contacts.index');
    Route::post('/evacuation-posts/nearby', [EvacuationPostController::class, 'nearby'])
        ->middleware('throttle:30,1')
        ->name('evacuation-posts.nearby');
    Route::post('/evacuation-posts/{evacuationPost}/directions', [EvacuationPostController::class, 'directions'])
        ->whereNumber('evacuationPost')
        ->middleware('throttle:30,1')
        ->name('evacuation-posts.directions');
    Route::get('/evacuation-posts', [EvacuationPostController::class, 'index'])
        ->name('evacuation-posts.index');
    Route::get('/map/risk-layers', [RiskMapConfigurationController::class, 'index'])
        ->name('map.risk-layers.index');
    Route::get('/map/risk-layers/{layer}/metadata', [InaRiskLayerController::class, 'metadata'])
        ->where('layer', '[a-z0-9_]+')
        ->name('map.risk-layers.metadata');
    Route::get('/map/risk-layers/{layer}/legend', [InaRiskLayerController::class, 'legend'])
        ->where('layer', '[a-z0-9_]+')
        ->name('map.risk-layers.legend');
    Route::get('/map/risk-layers/{layer}/exportImage', [InaRiskLayerController::class, 'raster'])
        ->where('layer', '[a-z0-9_]+')
        ->name('map.risk-layers.export-image');
    Route::get('/map/risk-layers/{layer}', [InaRiskLayerController::class, 'metadata'])
        ->where('layer', '[a-z0-9_]+')
        ->name('map.risk-layers.layer');
    Route::get('/map/irbi-districts', [IrbiDistrictMapController::class, 'index'])
        ->name('map.irbi-districts.index');
    Route::post('/location-analysis', LocationAnalysisController::class)
        ->middleware('throttle:30,1')
        ->name('location-analysis');
    Route::get('/geocode/reverse', ReverseGeocodingController::class)
        ->middleware('throttle:20,1')
        ->name('geocode.reverse');
});

// Autentikasi publik
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Route yang membutuhkan autentikasi
Route::middleware('auth:sanctum')->group(function () {
    Route::middleware('officer')->group(function () {
        Route::patch(
            '/reports/{id}/verification',
            [DisasterReportController::class, 'verify']
        );

        Route::patch(
            '/reports/{id}/handling',
            [DisasterReportController::class, 'updateHandlingStatus']
        );
    });
    // Profil pengguna yang sedang login
    Route::get('/user', function (Request $request) {
        return response()->json($request->user());
    });
    Route::patch('/user', [ProfileController::class, 'update']);

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // Notifikasi hanya dapat dibaca dan diperbarui oleh penerimanya.
    Route::get('/v1/me/notifications', [NotificationController::class, 'index']);
    Route::patch('/v1/me/notifications/{id}/read', [NotificationController::class, 'markRead'])
        ->whereNumber('id');

    Route::prefix('v1')->name('v1.')->group(function (): void {
        Route::middleware('admin')->prefix('/operations')->group(function (): void {
            Route::get('/evacuation-posts', [AdminEvacuationPostController::class, 'index'])->name('operations.evacuation-posts.index');
            Route::get('/evacuation-posts/{evacuationPost}', [AdminEvacuationPostController::class, 'show'])->whereNumber('evacuationPost')->name('operations.evacuation-posts.show');
            Route::get('/evacuation-candidates', [EvacuationCandidateReviewController::class, 'index'])->name('operations.evacuation-candidates.index');
            Route::get('/evacuation-candidates/{candidate}', [EvacuationCandidateReviewController::class, 'show'])->whereNumber('candidate')->name('operations.evacuation-candidates.show');
            Route::post('/evacuation-candidates/{candidate}/verify-coordinates', [EvacuationCandidateReviewController::class, 'verifyCoordinates'])->whereNumber('candidate')->name('operations.evacuation-candidates.verify-coordinates');
            Route::post('/evacuation-candidates/{candidate}/approve', [EvacuationCandidateReviewController::class, 'approve'])->whereNumber('candidate')->name('operations.evacuation-candidates.approve');
            Route::post('/evacuation-candidates/{candidate}/decision', [EvacuationCandidateReviewController::class, 'decide'])->whereNumber('candidate')->name('operations.evacuation-candidates.decision');
            Route::get('/early-warnings', [AdminEarlyWarningController::class, 'index'])->name('operations.early-warnings.index');
            Route::get('/early-warnings/{earlyWarning}', [AdminEarlyWarningController::class, 'show'])->whereNumber('earlyWarning')->name('operations.early-warnings.show');
            Route::get('/early-warnings/{earlyWarning}/districts', [AdminEarlyWarningController::class, 'districts'])->whereNumber('earlyWarning')->name('operations.early-warnings.districts');
            Route::post('/early-warnings/{earlyWarning}/districts', [AdminEarlyWarningController::class, 'storeDistricts'])->whereNumber('earlyWarning')->name('operations.early-warnings.districts.store');
            Route::delete('/early-warnings/{earlyWarning}/districts/{districtCode}', [AdminEarlyWarningController::class, 'destroyDistrict'])->whereNumber('earlyWarning')->where('districtCode', '[A-Za-z0-9._-]+')->name('operations.early-warnings.districts.destroy');
        });
        Route::patch('/operations/evacuation-posts/{evacuationPost}/status', [EvacuationPostOperationsController::class, 'updateStatus'])
            ->middleware('admin')
            ->whereNumber('evacuationPost')
            ->name('operations.evacuation-posts.status');
        Route::patch('/operations/evacuation-posts/{evacuationPost}/occupancy', [EvacuationPostOperationsController::class, 'updateOccupancy'])
            ->middleware('admin')
            ->whereNumber('evacuationPost')
            ->name('operations.evacuation-posts.occupancy');
        Route::get('/operations/evacuation-posts/{evacuationPost}/history', [EvacuationPostOperationsController::class, 'history'])
            ->middleware('admin')
            ->whereNumber('evacuationPost')
            ->name('operations.evacuation-posts.history');
        Route::get('/operations/queue', [AdminOperationsController::class, 'queue'])
            ->middleware('admin')
            ->name('operations.queue');
        Route::get('/field/tasks', [FieldTaskController::class, 'index'])
            ->middleware('officer')
            ->name('field.tasks.index');
        Route::patch('/operations/reports/{id}/assignment', [DisasterReportController::class, 'assign'])
            ->middleware('admin')
            ->whereNumber('id')
            ->name('operations.reports.assignment');
        Route::post('/sos', [SosRequestController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('sos.store');
        Route::get('/me/sos', [SosRequestController::class, 'index'])
            ->name('me.sos.index');
        Route::get('/me/sos/{id}', [SosRequestController::class, 'show'])
            ->whereNumber('id')
            ->name('me.sos.show');
        Route::patch('/operations/sos/{id}/status', [SosRequestController::class, 'updateStatus'])
            ->middleware('officer')
            ->whereNumber('id')
            ->name('operations.sos.status');
    });

    // Laporan bencana
    Route::get('/reports', [DisasterReportController::class, 'index']);
    Route::post('/reports', [DisasterReportController::class, 'store']);
    Route::get('/reports/{id}', [DisasterReportController::class, 'show']);

});

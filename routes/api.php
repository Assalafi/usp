<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| Shared Hostel API (consumed by SBRS and PG student portals)
|--------------------------------------------------------------------------
| Exposes hostel operations to the SBRS and PG portals. SBRS self-service
| beds use bed_type = 3. PG returning-student self-service uses bed_type = 4,
| new-student self-service uses bed_type = 6, and PG-admin assignments use
| reserved bed_type = 5. Existing assigned spaces remain readable by PG ID.
*/
Route::prefix('v1/hostel')->middleware(['hostel.api', 'throttle:120,1'])->group(function () {
    Route::get('overview', [\App\Http\Controllers\Api\HostelApiController::class, 'overview']);
    Route::get('blocks', [\App\Http\Controllers\Api\HostelApiController::class, 'blocks']);
    Route::get('rooms', [\App\Http\Controllers\Api\HostelApiController::class, 'rooms']);
    Route::get('beds', [\App\Http\Controllers\Api\HostelApiController::class, 'beds']);
    Route::get('pin-status', [\App\Http\Controllers\Api\HostelApiController::class, 'pinStatus']);
    Route::post('validate-pin', [\App\Http\Controllers\Api\HostelApiController::class, 'validatePin']);
    Route::post('reserve', [\App\Http\Controllers\Api\HostelApiController::class, 'reserve']);
    Route::get('status', [\App\Http\Controllers\Api\HostelApiController::class, 'status']);
    Route::post('release', [\App\Http\Controllers\Api\HostelApiController::class, 'release']);
    Route::post('confirm-payment', [\App\Http\Controllers\Api\HostelApiController::class, 'confirmPayment']);
    Route::post('confirm-pin-payment', [\App\Http\Controllers\Api\HostelApiController::class, 'confirmPinPayment']);
    // PG Hostel Management: only type 5 (PG reserved) inventory is exposed.
    Route::get('pg-admin/spaces', [\App\Http\Controllers\Api\HostelApiController::class, 'pgAdminSpaces']);
    Route::get('pg-admin/permit', [\App\Http\Controllers\Api\HostelApiController::class, 'pgAdminPermit']);
    Route::get('pg-admin/ug-lookup', [\App\Http\Controllers\Api\HostelApiController::class, 'pgAdminUgLookup']);
    Route::get('pg-admin/pin-status', [\App\Http\Controllers\Api\HostelApiController::class, 'pgAdminPinStatus']);
    Route::post('pg-admin/allocate', [\App\Http\Controllers\Api\HostelApiController::class, 'pgAdminAllocate']);
    Route::post('pg-admin/release', [\App\Http\Controllers\Api\HostelApiController::class, 'pgAdminRelease']);
});

Route::prefix('v1/remita-split-report')
    ->middleware(['remita.split.api', 'throttle:60,1'])
    ->group(function () {
        Route::get('summary', [\App\Http\Controllers\Api\RemitaSplitReportController::class, 'summary']);
    });

Route::prefix('v1/finance-summary')
    ->middleware(['remita.split.api', 'throttle:60,1'])
    ->group(function () {
        Route::get('summary', [\App\Http\Controllers\Api\RemitaSplitReportController::class, 'summary']);
    });

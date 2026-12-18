<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Salary_Maintenance;
use App\Http\Controllers\Banned_Word;
use App\Http\Controllers\Profile;
use App\Http\Controllers\Home;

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

Route::middleware(['web', 'auth'])->group(function () {
    /**
     * User endpoint
     */
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    /**
     * Dashboard endpoint
     */
    Route::get('/dashboard', [Home::class, 'dashboardData']);

    /**
     * Salary Maintenance Routes
     */
    Route::prefix('salary_maintenance')->group(function () {
        Route::get('/fetch', [Salary_Maintenance::class, 'fetchSales']);
        Route::get('/get_list', [Salary_Maintenance::class, 'get_list']);
        Route::get('/get_list_page', [Salary_Maintenance::class, 'get_list_page']);
        Route::get('/month-details/{month}/{year}', [Salary_Maintenance::class, 'monthDetails']);
        Route::get('/id/{id?}', [Salary_Maintenance::class, 'id'])->where('id', '[A-Za-z0-9+/=]+');
        Route::get('/check-date', [Salary_Maintenance::class, 'checkDate']);
        Route::post('/insert_data', [Salary_Maintenance::class, 'insertData']);
        Route::post('/save_date_total_sale', [Salary_Maintenance::class, 'save_date_total_sale']);
        Route::put('/update/{id}', [Salary_Maintenance::class, 'update']);
        Route::delete('/delete/{id}', [Salary_Maintenance::class, 'destroy']);
    });

    /**
     * Banned Words Routes
     */
    Route::prefix('banned_word')->group(function () {
        Route::get('/get_list', [Banned_Word::class, 'get_list']);
        Route::post('/add', [Banned_Word::class, 'add']);
        Route::post('/check', [Banned_Word::class, 'check']);
        Route::post('/ai-reply', [Banned_Word::class, 'aiReply'])->middleware('throttle:ai-reply');
        Route::get('/ai-reply-status/{requestId}', [Banned_Word::class, 'aiReplyStatus'])->middleware('throttle:60,1');
        Route::put('/update/{id}', [Banned_Word::class, 'update']);
        Route::delete('/delete/{id}', [Banned_Word::class, 'destroy']);
    });

    /**
     * Profile Routes
     */
    Route::prefix('profile')->group(function () {
        Route::post('/update', [Profile::class, 'update']);
    });
});

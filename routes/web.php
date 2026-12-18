<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Home;
use App\Http\Controllers\Salary_Maintenance;
use App\Http\Controllers\Profile;
use App\Http\Controllers\Banned_Word;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\Login;
use Illuminate\Support\Facades\Artisan;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/
// -------------------- LOGIN (React) --------------------
Route::middleware('guest')->group(function () {
    // Serve React login page
    Route::get('/', function () {
        return view('login-react');
    })->name('login');
    Route::get('/login', function () {
        return view('login-react');
    })->name('login');

    // API endpoints for login
    Route::post('/auth/login/validate', [Login::class, 'validateLogin'])->name('login.validate');

    // Registration (also React now)
    Route::get('/registration', function () {
        return view('login-react');
    })->name('login.registration');
    Route::post('/register', [Login::class, 'register'])->name('login.register');
    Route::post('/checkEmail', [Login::class, 'checkEmail'])->name('login.checkEmail');

});

// -------------------- LOGOUT --------------------
Route::get('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout');

Route::middleware(['auth', 'nocache'])->group(function () {
    Route::get('/', function () {
        return view('app');
    })->name('home');
    Route::get('home', function () {
        return view('app');
    })->name('home');
    Route::get('dashboard', function () {
        return view('app');
    })->name('dashboard');
    // React routes - all point to React app
    Route::get('profile', function () {
        return view('app');
    })->name('profile');
    Route::get('banned_word', function () {
        return view('app');
    })->name('banned.word');
    Route::get('salary_maintenance', function () {
        return view('app');
    })->name('salary_maintenance');

    // API endpoints for React
    Route::post('banned_word/add', [Banned_Word::class, 'add'])->name('bannedword.add');
    Route::post('banned_word/check', [Banned_Word::class, 'check'])->name('bannedword.check');
    Route::match(['get', 'post'], 'banned_word/get_list', [Banned_Word::class, 'get_list']);
    Route::put('banned_word/update/{id}', [Banned_Word::class, 'update']);
    Route::delete('banned_word/delete/{id}', [Banned_Word::class, 'destroy']);
    Route::post('/profile/update', [Profile::class, 'update'])->name('profile.update');
    Route::get('salary_maintenance/fetch', [Salary_Maintenance::class, 'fetchSales'])->name('sales.fetch');
    Route::get('salary_maintenance/month-details/{month}/{year}', [Salary_Maintenance::class, 'monthDetails']);
    Route::get('salary_maintenance/id/{id?}', [Salary_Maintenance::class, 'id'])->where('id', '[A-Za-z0-9+/=]+'); // restrict URL segment to valid base64
    Route::get('salary_maintenance/add', [Salary_Maintenance::class, 'add']);
    Route::get('salary_maintenance/check-date', [Salary_Maintenance::class, 'checkDate']);
    Route::post('salary_maintenance/insert_data', [Salary_Maintenance::class, 'insertData']);
    Route::post('salary_maintenance/save_date_total_sale', [Salary_Maintenance::class, 'save_date_total_sale']);
    Route::match(['get', 'post'], 'salary_maintenance/get_list', [Salary_Maintenance::class, 'get_list']);
    Route::match(['get', 'post'], 'salary_maintenance/get_list_page', [Salary_Maintenance::class, 'get_list_page']);
    Route::put('salary_maintenance/update/{id}', [Salary_Maintenance::class, 'update']);
    Route::delete('salary_maintenance/delete/{id}', [Salary_Maintenance::class, 'destroy']);
    // other protected routes...
});

// -------------------- GOOGLE AUTH --------------------
Route::get('auth/google', [GoogleController::class, 'redirectToGoogle'])->middleware('guest')->name('google.redirect');
Route::get('auth/google/callback', [GoogleController::class, 'handleGoogleCallback'])->middleware('guest')->name('google.callback');

// -------------------- SESSION DEBUG --------------------
Route::get('/check-session', function () {
    if (auth()->check()) {
        return response()->json([
            'authenticated' => true,
            'user_id' => auth()->id(),
            'user_email' => auth()->user()->email ?? 'N/A',
            'session_id' => session()->getId(),
        ]);
    } else {
        return response()->json([
            'authenticated' => false,
            'session_id' => session()->getId(),
            'cookies' => request()->cookie(),
        ]);
    }
});

Route::get('/debug-google-callback', function () {
    return response()->json([
        'session_id' => session()->getId(),
        'session_data' => session()->all(),
        'auth_check' => auth()->check(),
        'auth_id' => auth()->id(),
        'cookie_laravel_session' => request()->cookie('XSRF-TOKEN'),
    ]);
});

//clear
Route::get('/clear-cache', function() {
    //Artisan::call('cache:clear');
    Artisan::call('route:clear');
    Artisan::call('config:clear');
    Artisan::call('view:clear');

    return 'All caches cleared!';
});


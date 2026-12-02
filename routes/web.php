<?php

use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\WebsiteController;
use App\Http\Controllers\Auth\LoginController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    return $request->user() ? redirect()->route('dashboard') : view('landing');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'show'])->name('register');
    Route::post('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'store'])
        ->middleware('throttle:5,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/analytics', \App\Http\Controllers\AnalyticsController::class)->name('analytics');

    Route::get('/analytics/export', \App\Http\Controllers\ExportController::class)
        ->middleware('throttle:30,1')->name('analytics.export');

    Route::post('/analytics/ai', \App\Http\Controllers\AiInsightController::class)
        ->middleware('throttle:6,1')->name('analytics.ai');

    Route::get('/account', [\App\Http\Controllers\AccountController::class, 'show'])->name('account');
    Route::put('/account/profile', [\App\Http\Controllers\AccountController::class, 'profile'])
        ->middleware('throttle:20,1')->name('account.profile');
    Route::put('/account/password', [\App\Http\Controllers\AccountController::class, 'password'])
        ->middleware('throttle:10,1')->name('account.password');

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', function (Request $request) {
        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'client.dashboard');
    })->name('dashboard');

    Route::get('/admin/dashboard', function (Request $request) {
        $input = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $search = trim((string) ($input['q'] ?? ''));
        // % aur _ ko normal text maano
        $like = '%'.addcslashes($search, '%_\\').'%';

        return view('admin.dashboard', [
            'clientCount' => User::where('role', User::ROLE_CLIENT)->count(),
            'websiteCount' => \App\Models\Website::count(),
            'demoCount' => \App\Models\Website::where('data_source', 'demo')->count(),
            'verifiedCount' => \App\Models\GoogleConnection::where('connection_status', 'connected')->count(),
            'search' => $search,
            'pendingUsers' => User::where('role', User::ROLE_CLIENT)->where('status', User::STATUS_PENDING)->oldest()->get(),
            'recentWebsites' => \App\Models\Website::with('user')
                ->when($search !== '', fn ($query) => $query->where(fn ($group) => $group
                    ->where('name', 'ilike', $like)
                    ->orWhere('url', 'ilike', $like)
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'ilike', $like))))
                ->latest('id')->limit($search !== '' ? 50 : 10)->get(),
        ]);
    })->middleware('role:admin')->name('admin.dashboard');

    Route::get('/client/dashboard', function (Request $request) {
        // Sirf logged-in client ki websites
        return view('client.dashboard', [
            'websites' => $request->user()->websites()->withMax('dailyMetrics', 'metric_date')->with('googleConnection')->orderBy('name')->get(),
        ]);
    })->middleware('role:client')->name('client.dashboard');
});

Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('clients/{client}/approve', [\App\Http\Controllers\Admin\ApprovalController::class, 'approve'])
        ->middleware('throttle:60,1')->name('clients.approve');
    Route::post('clients/{client}/reject', [\App\Http\Controllers\Admin\ApprovalController::class, 'reject'])
        ->middleware('throttle:60,1')->name('clients.reject');
    Route::resource('clients', ClientController::class)->except(['show', 'destroy']);
    Route::get('websites/{website}/google', [\App\Http\Controllers\Admin\GoogleConnectionController::class, 'show'])->name('google.show');
    Route::post('websites/{website}/google', [\App\Http\Controllers\Admin\GoogleConnectionController::class, 'save'])->name('google.save');
    Route::post('websites/{website}/google/test', [\App\Http\Controllers\Admin\GoogleConnectionController::class, 'test'])
        ->middleware('throttle:10,1')->name('google.test');
    Route::post('websites/{website}/google/sync', \App\Http\Controllers\Admin\SyncController::class)->name('google.sync');
    Route::resource('websites', WebsiteController::class)->except(['show', 'destroy']);
});

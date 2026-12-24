<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => false,
    ]);
})->name('home');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Riwayat: admin semua, penghuni miliknya (dibatasi di controller)
    Route::get('/riwayat', [ActivityController::class, 'index'])->name('activities.index');

    // Foto profil (admin & penghuni)
    Route::post('/profile/foto', [ProfileController::class, 'updateFoto'])->name('profile.foto');
    

    // Profil bawaan Breeze
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ===== Khusus ADMIN =====
    Route::middleware('role:admin')->group(function () {
        Route::get('rooms/search', [RoomController::class, 'search'])->name('rooms.search');
        Route::get('rooms/cek-kode', [RoomController::class, 'cekKode'])->name('rooms.cek-kode');
        Route::resource('rooms', RoomController::class); // show = detail kamar

        Route::get('tenants/cek-nik', [TenantController::class, 'cekNik'])->name('tenants.cek-nik');
        Route::patch('tenants/{tenant}/checkin', [TenantController::class, 'checkin'])->name('tenants.checkin');
        Route::patch('tenants/{tenant}/checkout', [TenantController::class, 'checkout'])->name('tenants.checkout');
        Route::patch('tenants/{tenant}/pindah', [TenantController::class, 'pindah'])->name('tenants.pindah');
        Route::resource('tenants', TenantController::class)->except('show');

        Route::get('bills/create', [BillController::class, 'create'])->name('bills.create');
        Route::post('bills/generate', [BillController::class, 'generate'])->name('bills.generate');
        Route::get('bills/periode', [BillController::class, 'periode'])->name('bills.periode');

        // Menu Laporan
        Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('laporan/excel', [ReportController::class, 'excel'])->name('reports.excel');
        Route::get('bills/lunas', [BillController::class, 'lunasIndex'])->name('bills.lunas-index');
        Route::patch('bills/{bill}/lunas', [BillController::class, 'tandaiLunas'])->name('bills.lunas');
        Route::patch('bills/{bill}/tolak', [BillController::class, 'tolak'])->name('bills.tolak');
        Route::delete('bills/{bill}', [BillController::class, 'destroy'])->name('bills.destroy');

        Route::patch('complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])->name('complaints.status');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    });

    // ===== ADMIN dan PENGHUNI (data dibatasi di controller) =====
    Route::get('bills', [BillController::class, 'index'])->name('bills.index');
    Route::get('bills/{bill}/pdf', [BillController::class, 'pdf'])->name('bills.pdf');
    Route::get('complaints', [ComplaintController::class, 'index'])->name('complaints.index');

    // ===== Khusus PENGHUNI =====
    Route::middleware('role:penghuni')->group(function () {
        Route::post('bills/{bill}/bukti', [BillController::class, 'uploadBukti'])->name('bills.bukti');
        Route::post('complaints', [ComplaintController::class, 'store'])->name('complaints.store');
        Route::put('complaints/{complaint}', [ComplaintController::class, 'update'])->name('complaints.update');
        Route::delete('complaints/{complaint}', [ComplaintController::class, 'destroy'])->name('complaints.destroy');
    });
});

require __DIR__ . '/auth.php';

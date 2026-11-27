<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Livewire\Admin\UserManager;
use App\Livewire\Auth\Login;
use App\Livewire\Bills\BillDetailManager;
use App\Livewire\Bills\CreateBillForm;
use App\Livewire\Bills\Index;
use App\Livewire\Public\BillPortal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/bills');

// Publik (tanpa akun): Gerbang Nama + tagihan teman
Route::get('/s/{uuid}', BillPortal::class)->name('public.bill');

// Registrasi publik sengaja tidak ada. Akun dibuat Admin lewat /akun.
Route::get('/masuk', Login::class)->middleware('guest')->name('login');

Route::post('/keluar', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('/bills', Index::class)->name('bills.index');
    Route::get('/bills/baru', CreateBillForm::class)->name('bills.create');
    Route::get('/bills/{bill}', BillDetailManager::class)->name('bills.show');
    Route::get('/bills/{bill}/ubah', CreateBillForm::class)->name('bills.edit');

    Route::get('/akun', UserManager::class)
        ->middleware('can:manage-users')
        ->name('users.index');
});

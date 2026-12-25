<?php

use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\AccountingPeriodController;
use App\Http\Controllers\Settings\AppSettingController;
use App\Http\Controllers\Settings\CategoryController;
use App\Http\Controllers\Settings\FundSourceController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\ReportTemplateController;
use App\Http\Controllers\Settings\SchoolProfileController;
use App\Http\Controllers\Settings\SystemSettingController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    // Rute profil & preferensi pribadi (dapat diakses bendahara maupun pembaca)
    Route::get('profil', [ProfileController::class, 'edit'])->name('profile.index');
    Route::redirect('settings', 'settings/profile');
    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('settings/password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('settings/appearance', fn () => Inertia::render('profile/Index', [
        'initialTab' => 'preferences',
        'mustVerifyEmail' => false,
        'status' => session('status'),
    ]))->name('appearance');

    // Rute Pengelolaan Sekolah (khusus bendahara, dijaga oleh Policy)
    Route::prefix('pengaturan')->name('settings.')->group(function () {
        Route::redirect('/', '/pengaturan/profil');

        Route::get('profil', [SchoolProfileController::class, 'edit'])->name('school-profile.edit');
        Route::post('profil', [SchoolProfileController::class, 'update'])->name('school-profile.update');

        Route::get('umum', [AppSettingController::class, 'edit'])->name('general.edit');
        Route::put('umum', [AppSettingController::class, 'update'])->name('general.update');

        Route::get('sistem', [SystemSettingController::class, 'edit'])->name('system.edit');
        Route::put('sistem', [SystemSettingController::class, 'update'])->name('system.update');

        Route::get('pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('pembaca', [UserController::class, 'index'])->name('readers.index');
        Route::post('pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('pengguna/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');

        Route::get('akun', [AccountController::class, 'index'])->name('accounts.index');
        Route::post('akun', [AccountController::class, 'store'])->name('accounts.store');
        Route::put('akun/{account}', [AccountController::class, 'update'])->name('accounts.update');
        Route::patch('akun/{account}/toggle-active', [AccountController::class, 'toggleActive'])->name('accounts.toggle-active');
        Route::delete('akun/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');

        Route::get('kategori', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('kategori', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('kategori/{category}/toggle-active', [CategoryController::class, 'toggleActive'])->name('categories.toggle-active');
        Route::delete('kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('sumber-dana', [FundSourceController::class, 'index'])->name('fund-sources.index');
        Route::post('sumber-dana', [FundSourceController::class, 'store'])->name('fund-sources.store');
        Route::put('sumber-dana/{fundSource}', [FundSourceController::class, 'update'])->name('fund-sources.update');
        Route::patch('sumber-dana/{fundSource}/toggle-active', [FundSourceController::class, 'toggleActive'])->name('fund-sources.toggle-active');
        Route::delete('sumber-dana/{fundSource}', [FundSourceController::class, 'destroy'])->name('fund-sources.destroy');

        Route::get('template', [ReportTemplateController::class, 'index'])->name('templates.index');
        Route::post('template', [ReportTemplateController::class, 'store'])->name('templates.store');
        Route::put('template/{reportTemplate}', [ReportTemplateController::class, 'update'])->name('templates.update');
        Route::post('template/{reportTemplate}/duplicate', [ReportTemplateController::class, 'duplicate'])->name('templates.duplicate');
        Route::patch('template/{reportTemplate}/default', [ReportTemplateController::class, 'setDefault'])->name('templates.set-default');
        Route::delete('template/{reportTemplate}', [ReportTemplateController::class, 'destroy'])->name('templates.destroy');

        Route::get('periode', [AccountingPeriodController::class, 'index'])->name('periods.index');
        Route::post('periode/close', [AccountingPeriodController::class, 'close'])->name('periods.close');
        Route::post('periode/reopen', [AccountingPeriodController::class, 'reopen'])->name('periods.reopen');
    });
});

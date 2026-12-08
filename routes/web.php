<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminChatController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminOptionController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminTariffController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicOrderController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('public.home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:20,1')
    ->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/summary', [AdminDashboardController::class, 'summary'])->name('summary');

    Route::get('/orders/create', [AdminDashboardController::class, 'createOrder'])->name('orders.create');
    Route::post('/orders', [AdminDashboardController::class, 'storeOrder'])->name('orders.store');
    Route::get('/orders/{order}', [AdminDashboardController::class, 'showOrder'])->name('orders.show');
    Route::get('/orders/{order}/receipt', [AdminDashboardController::class, 'receipt'])->name('orders.receipt');
    Route::post('/orders/{order}/files', [AdminDashboardController::class, 'addFiles'])->name('orders.files.add');
    Route::delete('/orders/{order}/files/{file}', [AdminDashboardController::class, 'destroyFile'])->name('orders.files.destroy');
    Route::post('/orders/{order}/status', [AdminDashboardController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/details', [AdminDashboardController::class, 'updateDetails'])->name('orders.details');
    Route::post('/orders/{order}/paid', [AdminDashboardController::class, 'markPaid'])->name('orders.paid');
    Route::get('/orders/{order}/payment-proof', [AdminDashboardController::class, 'paymentProof'])->name('orders.payment-proof');
    Route::post('/orders/{order}/payment-proof', [AdminDashboardController::class, 'uploadPaymentProof'])->name('orders.payment-proof.upload');
    Route::post('/orders/{order}/payment-reject', [AdminDashboardController::class, 'rejectPaymentProof'])->name('orders.payment-reject');
    Route::delete('/orders/{order}', [AdminDashboardController::class, 'destroyOrder'])->name('orders.destroy');

    Route::get('/files/{file}/download', [AdminDashboardController::class, 'downloadFile'])->name('files.download');
    Route::get('/files/{file}/preview', [AdminDashboardController::class, 'previewFile'])->name('files.preview');

    Route::get('/tariffs', [AdminTariffController::class, 'index'])->name('tariffs.index');
    Route::post('/tariffs', [AdminTariffController::class, 'store'])->name('tariffs.store');
    Route::patch('/tariffs/reorder', [AdminTariffController::class, 'reorder'])->name('tariffs.reorder');
    Route::patch('/tariffs', [AdminTariffController::class, 'bulkUpdate'])->name('tariffs.bulk-update');
    Route::patch('/tariffs/{tariff}', [AdminTariffController::class, 'update'])->name('tariffs.update');
    Route::delete('/tariffs/{tariff}', [AdminTariffController::class, 'destroy'])->name('tariffs.destroy');

    Route::get('/options', [AdminOptionController::class, 'index'])->name('options.index');
    Route::post('/options', [AdminOptionController::class, 'store'])->name('options.store');
    Route::patch('/options', [AdminOptionController::class, 'bulkUpdate'])->name('options.bulk-update');
    Route::delete('/options/{option}', [AdminOptionController::class, 'destroy'])->name('options.destroy');

    Route::get('/chats', [AdminChatController::class, 'index'])->name('chats.index');
    Route::get('/chats/{session}/messages', [AdminChatController::class, 'messages'])->name('chats.messages');
    Route::post('/chats/{session}/reply', [AdminChatController::class, 'sendReply'])->name('chats.reply');
    Route::post('/chats/{session}/resume-bot', [AdminChatController::class, 'resumeBot'])->name('chats.resume-bot');

    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [AdminReportController::class, 'exportCsv'])->name('reports.export');

    Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
    Route::get('/settings/whatsapp/status', [AdminSettingController::class, 'whatsappStatus'])->name('settings.whatsapp.status');
    Route::get('/settings/whatsapp/qr', [AdminSettingController::class, 'whatsappQr'])->name('settings.whatsapp.qr');
    Route::post('/settings/whatsapp/logout', [AdminSettingController::class, 'whatsappLogout'])->name('settings.whatsapp.logout');
    Route::post('/settings/whatsapp/test', [AdminSettingController::class, 'whatsappTest'])->name('settings.whatsapp.test');
    Route::post('/settings/gemini/test', [AdminSettingController::class, 'geminiTest'])->name('settings.gemini.test');
    Route::post('/settings/telegram/test', [AdminSettingController::class, 'telegramTest'])->name('settings.telegram.test');

    Route::get('/account', [AdminAccountController::class, 'edit'])->name('account.edit');
    Route::post('/account/profile', [AdminAccountController::class, 'updateProfile'])->name('account.profile');
    Route::post('/account/password', [AdminAccountController::class, 'updatePassword'])->name('account.password');
});

<?php

use App\Http\Controllers\Staff\StaffAuthController;
use App\Http\Controllers\Staff\StaffCheckInController;
use App\Http\Controllers\Staff\StaffContentShopController;
use App\Http\Controllers\Staff\StaffDashboardController;
use App\Http\Controllers\Staff\StaffFinanceController;
use App\Http\Controllers\Staff\StaffSupportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CỔNG VẬN HÀNH NHÂN VIÊN (/staff — STAFF PORTAL)
|--------------------------------------------------------------------------
| - Tách biệt hoàn toàn khỏi /admin (Zero-Danger & Default-Deny RBAC).
| - TUYỆT ĐỐI KHÔNG có route DELETE vĩnh viễn, KHÔNG xuất CSV danh sách User,
|   KHÔNG cấu hình Ngân hàng / API Key / Firewall / Backup / RBAC.
| - Mọi route đều kiểm tra quyền thực tế theo AdminRbacService (staff.permission).
*/

// Smart Root & Auth
Route::get('/', [StaffAuthController::class, 'index'])->name('index');
Route::get('/login', [StaffAuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [StaffAuthController::class, 'login'])
    ->middleware(['throttle:auth_attempts', 'turnstile'])
    ->name('login.submit');

Route::middleware(['staff.auth', 'two.factor'])->group(function () {
    Route::post('/logout', [StaffAuthController::class, 'logout'])->name('logout');

    // =========================================================================
    // 1. KHU VỰC CHUNG CHO MỌI NHÂN VIÊN
    // =========================================================================
    Route::get('/dashboard', [StaffDashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [StaffDashboardController::class, 'profile'])->name('profile');
    Route::post('/profile/password', [StaffDashboardController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/avatar', [StaffDashboardController::class, 'updateAvatar'])->name('profile.avatar');
    Route::get('/sop', [StaffDashboardController::class, 'sop'])->name('sop');

    // =========================================================================
    // 2. SỰ KIỆN & LỄ TÂN (guests.view / rsvp.moderate)
    // =========================================================================
    Route::prefix('checkin')->middleware('staff.permission:guests.view')->name('checkin.')->group(function () {
        Route::get('/', [StaffCheckInController::class, 'index'])->name('index');
        Route::post('/guests/{guestId}', [StaffCheckInController::class, 'checkIn'])->whereNumber('guestId')->name('mark');
        Route::post('/guests/{guestId}/cancel', [StaffCheckInController::class, 'cancel'])->whereNumber('guestId')->name('cancel');
        Route::post('/weddings/{weddingId}/walk-in', [StaffCheckInController::class, 'walkIn'])->whereNumber('weddingId')->name('walk_in');
    });

    Route::prefix('seating')->middleware('staff.permission:guests.view')->name('seating.')->group(function () {
        Route::get('/', [StaffCheckInController::class, 'seating'])->name('index');
        Route::post('/guests/{guestId}/assign', [StaffCheckInController::class, 'assignTable'])->whereNumber('guestId')->name('assign');
    });

    Route::prefix('wishes')->middleware('staff.permission:rsvp.moderate')->name('wishes.')->group(function () {
        Route::get('/', [StaffCheckInController::class, 'wishes'])->name('index');
        Route::post('/{id}/toggle', [StaffCheckInController::class, 'toggleWish'])->whereNumber('id')->name('toggle');
    });

    Route::prefix('guest-photos')->middleware('staff.permission:rsvp.moderate')->name('guest_photos.')->group(function () {
        Route::get('/', [StaffCheckInController::class, 'guestPhotos'])->name('index');
        Route::post('/{id}/toggle', [StaffCheckInController::class, 'toggleGuestPhoto'])->whereNumber('id')->name('toggle');
    });

    // =========================================================================
    // 3. CHĂM SÓC KHÁCH HÀNG & KIỂM DUYỆT (support.view / weddings.view / rsvp.moderate)
    // =========================================================================
    Route::prefix('support')->middleware('staff.permission:support.view')->name('support.')->group(function () {
        Route::get('/', [StaffSupportController::class, 'index'])->name('index');
        Route::get('/{ticket}', [StaffSupportController::class, 'show'])->whereNumber('ticket')->name('show');
        Route::post('/{ticket}/reply', [StaffSupportController::class, 'reply'])->whereNumber('ticket')->name('reply');
        Route::post('/{ticket}/status', [StaffSupportController::class, 'updateStatus'])->whereNumber('ticket')->name('status');
        Route::post('/{ticket}/escalate', [StaffSupportController::class, 'escalate'])->whereNumber('ticket')->name('escalate');
        Route::post('/{ticket}/assign', [StaffSupportController::class, 'assign'])->whereNumber('ticket')->name('assign');
    });

    Route::prefix('contacts')->middleware('staff.permission:support.view')->name('contacts.')->group(function () {
        Route::get('/', [StaffSupportController::class, 'contacts'])->name('index');
        Route::post('/{contact}', [StaffSupportController::class, 'updateContact'])->whereNumber('contact')->name('update');
    });

    Route::prefix('lookup')->middleware('staff.permission:support.view|weddings.view')->name('lookup.')->group(function () {
        Route::get('/', [StaffSupportController::class, 'lookup'])->name('index');
    });

    Route::prefix('moderation')->middleware('staff.permission:support.view|rsvp.moderate')->name('moderation.')->group(function () {
        Route::get('/', [StaffSupportController::class, 'moderation'])->name('index');
        Route::post('/reviews/{review}/status', [StaffSupportController::class, 'updateReviewStatus'])->whereNumber('review')->name('review_status');
        Route::post('/reports/{report}/resolve', [StaffSupportController::class, 'resolveReport'])->whereNumber('report')->name('report_resolve');
    });

    // =========================================================================
    // 4. TÀI CHÍNH & ĐỐI SOÁT 4-EYES (finance.view / finance.reconcile / finance.refund)
    // =========================================================================
    Route::prefix('orders')->middleware('staff.permission:finance.view')->name('orders.')->group(function () {
        Route::get('/', [StaffFinanceController::class, 'orders'])->name('index');
        Route::post('/{id}/verify-gateway', [StaffFinanceController::class, 'verifyGateway'])
            ->whereNumber('id')
            ->middleware('staff.permission:finance.reconcile')
            ->name('verify_gateway');
    });

    Route::prefix('reconciliations')->middleware('staff.permission:finance.view')->name('reconciliations.')->group(function () {
        Route::get('/', [StaffFinanceController::class, 'reconciliations'])->name('index');
        Route::post('/', [StaffFinanceController::class, 'storeReconciliation'])
            ->middleware('staff.permission:finance.reconcile|finance.refund')
            ->name('store');
    });

    Route::prefix('invoices')->middleware('staff.permission:finance.view')->name('invoices.')->group(function () {
        Route::get('/', [StaffFinanceController::class, 'invoices'])->name('index');
        Route::post('/', [StaffFinanceController::class, 'storeInvoice'])
            ->middleware('staff.permission:finance.reconcile')
            ->name('store');
    });

    Route::prefix('commissions')->middleware('staff.permission:finance.view')->name('commissions.')->group(function () {
        Route::get('/', [StaffFinanceController::class, 'commissions'])->name('index');
    });

    // =========================================================================
    // 5. MẪU THIỆP, NỘI DUNG & SHOP (Không có nút xóa vĩnh viễn)
    // =========================================================================
    Route::prefix('templates')->middleware('staff.permission:templates.view')->name('templates.')->group(function () {
        Route::get('/', [StaffContentShopController::class, 'templates'])->name('index');
        Route::post('/{id}/toggle-active', [StaffContentShopController::class, 'toggleTemplate'])
            ->whereNumber('id')
            ->middleware('staff.permission:templates.publish')
            ->name('toggle');
    });

    Route::prefix('blog')->middleware('staff.permission:content.view')->name('blog.')->group(function () {
        Route::get('/', [StaffContentShopController::class, 'blog'])->name('index');
        Route::post('/', [StaffContentShopController::class, 'storeBlog'])
            ->middleware('staff.permission:content.edit')
            ->name('store');
        Route::post('/{post}/update', [StaffContentShopController::class, 'updateBlog'])
            ->whereNumber('post')
            ->middleware('staff.permission:content.edit')
            ->name('update');
    });

    Route::prefix('news')->middleware('staff.permission:content.view')->name('news.')->group(function () {
        Route::get('/', [StaffContentShopController::class, 'news'])->name('index');
        Route::post('/', [StaffContentShopController::class, 'storeNews'])
            ->middleware('staff.permission:content.edit')
            ->name('store');
    });

    Route::prefix('shop')->middleware('staff.permission:shop.view')->name('shop.')->group(function () {
        Route::get('/', [StaffContentShopController::class, 'shop'])->name('index');
        Route::post('/', [StaffContentShopController::class, 'storeShopProduct'])
            ->middleware('staff.permission:shop.edit')
            ->name('store');
        Route::post('/{id}/quick-update', [StaffContentShopController::class, 'quickUpdateShopProduct'])
            ->whereNumber('id')
            ->middleware('staff.permission:shop.edit')
            ->name('quick_update');
    });

    // =========================================================================
    // 6. ĐIỀU PHỐI QUẢN LÝ VẬN HÀNH (weddings.edit)
    // =========================================================================
    Route::prefix('radar')->middleware('staff.permission:weddings.edit')->name('radar.')->group(function () {
        Route::get('/', [StaffDashboardController::class, 'radar'])->name('index');
    });
});

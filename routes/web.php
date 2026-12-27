<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AppointmentAdminController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\CustomerPasswordController;
use App\Http\Controllers\Auth\CustomerRegistrationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CustomerBookingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerNotificationController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\CustomerPaymentController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\CustomerProfileController;
use App\Http\Controllers\CustomerReviewController;
use App\Http\Controllers\CustomerShoeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\MarketingContentController;
use App\Http\Controllers\MarketingInsightController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PassportController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentSubmissionAdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\QualityControlController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewAdminController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SopController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TreatmentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkController;
use App\Http\Controllers\WorkLogController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service:slug}', [PublicSiteController::class, 'service'])->where('service', '(?!create$)[a-z0-9-]+')->name('services.show');
Route::get('/how-it-works', [PublicSiteController::class, 'howItWorks'])->name('public.how-it-works');
Route::get('/about', [PublicSiteController::class, 'about'])->name('public.about');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    Route::get('/register', [CustomerRegistrationController::class, 'create'])->name('register');
    Route::post('/register', [CustomerRegistrationController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/forgot-password', [CustomerPasswordController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [CustomerPasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [CustomerPasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [CustomerPasswordController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::middleware('role:customer')->prefix('portal')->name('portal.')->group(function () {
        Route::get('/', [CustomerPortalController::class, 'index'])->name('dashboard');
        Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [CustomerBookingController::class, 'create'])->name('bookings.create');
        Route::get('/bookings/slots', [CustomerBookingController::class, 'slots'])->middleware('throttle:60,1')->name('bookings.slots');
        Route::post('/bookings', [CustomerBookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
        Route::get('/bookings/{appointment}', [CustomerBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{appointment}/cancel', [CustomerBookingController::class, 'cancel'])->name('bookings.cancel');
        Route::get('/booking-photos/{photo}', [CustomerBookingController::class, 'photo'])->name('booking-photos.file');
        Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::post('/orders/{order}/approval', [CustomerOrderController::class, 'approve'])->whereNumber('order')->name('orders.approval');
        Route::post('/orders/{order}/clarification', [CustomerOrderController::class, 'clarify'])->whereNumber('order')->name('orders.clarification');
        Route::get('/orders/{order}/payment', [CustomerPaymentController::class, 'show'])->whereNumber('order')->name('orders.payment');
        Route::post('/orders/{order}/payment-submissions', [CustomerPaymentController::class, 'store'])->middleware('throttle:10,1')->whereNumber('order')->name('orders.payment-submissions.store');
        Route::get('/orders/{order}/invoice.pdf', [CustomerPortalController::class, 'invoicePdf'])->whereNumber('order')->name('invoice.pdf');
        Route::get('/passports/{passport}', [CustomerPortalController::class, 'passport'])->name('passports.show');
        Route::get('/passports/{passport}/pdf', [CustomerPortalController::class, 'passportPdf'])->name('passports.pdf');
        Route::get('/photos/{photo}', [CustomerPortalController::class, 'photo'])->name('photos.file');
        Route::get('/profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
        Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/{notification}/read', [CustomerNotificationController::class, 'read'])->name('notifications.read');
        Route::post('/notifications/read-all', [CustomerNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::get('/reviews', [CustomerReviewController::class, 'index'])->name('reviews.index');
        Route::post('/orders/{order}/review', [CustomerReviewController::class, 'store'])->whereNumber('order')->name('reviews.store');
        Route::get('/shoes', [CustomerShoeController::class, 'index'])->name('shoes.index');
        Route::get('/shoes/{shoe}', [CustomerShoeController::class, 'show'])->whereNumber('shoe')->name('shoes.show');
    });

    Route::middleware('role:owner,operator,finance')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    });

    Route::middleware('role:owner,operator')->prefix('appointments')->name('appointments.')->group(function () {
        Route::get('/', [AppointmentAdminController::class, 'index'])->name('index');
        Route::get('/photos/{photo}', [AppointmentAdminController::class, 'photo'])->name('photos.file');
        Route::get('/{appointment}', [AppointmentAdminController::class, 'show'])->name('show');
        Route::post('/{appointment}/confirm', [AppointmentAdminController::class, 'confirm'])->name('confirm');
        Route::post('/{appointment}/reject', [AppointmentAdminController::class, 'reject'])->name('reject');
        Route::put('/{appointment}/reschedule', [AppointmentAdminController::class, 'reschedule'])->name('reschedule');
        Route::post('/{appointment}/convert', [AppointmentAdminController::class, 'convert'])->name('convert');
    });

    Route::middleware('role:owner,marketing')->prefix('admin/reviews')->name('reviews.admin.')->group(function () {
        Route::get('/', [ReviewAdminController::class, 'index'])->name('index');
        Route::put('/{review}', [ReviewAdminController::class, 'moderate'])->name('moderate');
    });

    // ---------------------------------------------------------------------
    // Orders & customers
    // ---------------------------------------------------------------------
    Route::middleware('role:owner,operator,finance')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('/orders/{order}/invoice/pdf', [OrderController::class, 'invoicePdf'])->name('orders.invoice.pdf');
    });

    Route::middleware('role:owner,operator')->group(function () {
        Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::post('/customers/{customer}/toggle-archive', [CustomerController::class, 'toggleArchive'])->name('customers.toggle-archive');

        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::post('/orders/{order}/shoes', [OrderController::class, 'addShoe'])->name('orders.shoes.store');
        Route::post('/orders/{order}/shoes/{shoe}/recommendations', [OrderController::class, 'storeRecommendation'])->name('orders.recommendations.store');
        Route::delete('/orders/{order}/recommendations/{orderService}', [OrderController::class, 'destroyRecommendation'])->name('orders.recommendations.destroy');
        Route::post('/orders/{order}/submit-approval', [OrderController::class, 'submitForApproval'])->name('orders.submit-approval');
        Route::post('/orders/{order}/approve', [OrderController::class, 'approve'])->name('orders.approve');
        Route::post('/orders/{order}/shoes/{shoe}/additional-services', [OrderController::class, 'addAdditionalService'])->name('orders.additional-services.store');
        Route::post('/orders/{order}/start-work', [OrderController::class, 'startWork'])->name('orders.start-work');
        Route::post('/orders/{order}/submit-qc', [OrderController::class, 'submitToQc'])->name('orders.submit-qc');
        Route::post('/orders/{order}/rework', [OrderController::class, 'rework'])->name('orders.rework');
        Route::post('/orders/{order}/complete', [OrderController::class, 'complete'])->name('orders.complete');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::put('/orders/{order}/schedule', [OrderController::class, 'updateSchedule'])->name('orders.schedule.update');
        Route::put('/shoes/{shoe}/inspection', [InspectionController::class, 'save'])->name('inspections.save');

        // Care Passport
        Route::get('/passports/{passport}', [PassportController::class, 'show'])->name('passports.show');
        Route::post('/passports/{passport}/photos', [PassportController::class, 'storePhotos'])->name('passports.photos.store');
        Route::delete('/passport-photos/{photo}', [PassportController::class, 'destroyPhoto'])->name('passports.photos.destroy');
        Route::get('/passport-photos/{photo}/file', [PassportController::class, 'photo'])->name('passports.photos.file');
        Route::put('/passports/{passport}/after', [PassportController::class, 'saveAfter'])->name('passports.after.save');
        Route::get('/passports/{passport}/print', [PassportController::class, 'print'])->name('passports.print');
        Route::get('/passports/{passport}/pdf', [PassportController::class, 'pdf'])->name('passports.pdf');

        // Work management, treatments, SOP & QC
        Route::get('/work', [WorkController::class, 'index'])->name('work.index');
        Route::get('/work/{order}', [WorkController::class, 'show'])->name('work.show');
        Route::get('/treatments/{treatment}', [TreatmentController::class, 'show'])->name('treatments.show');
        Route::put('/treatments/{treatment}/checklist', [TreatmentController::class, 'syncChecklist'])->name('treatments.checklist');
        Route::post('/treatments/{treatment}/complete', [TreatmentController::class, 'complete'])->name('treatments.complete');
        Route::post('/treatments/{treatment}/reopen', [TreatmentController::class, 'reopen'])->name('treatments.reopen');
        Route::post('/treatments/{treatment}/materials', [TreatmentController::class, 'useMaterial'])->name('treatments.materials.store');
        Route::post('/treatments/{treatment}/timer/start', [WorkLogController::class, 'start'])->name('work-logs.start');
        Route::post('/work-logs/{log}/stop', [WorkLogController::class, 'stop'])->name('work-logs.stop');
        Route::post('/treatments/{treatment}/work-logs', [WorkLogController::class, 'manual'])->name('work-logs.manual');
        Route::get('/quality-control', [QualityControlController::class, 'index'])->name('qc.index');
        Route::post('/passports/{passport}/quality-check', [QualityControlController::class, 'record'])->name('qc.record');
        Route::get('/sop', [SopController::class, 'index'])->name('sop.index');
    });

    Route::middleware('role:owner,operator,finance')->group(function () {
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    });

    // ---------------------------------------------------------------------
    // Services catalog (read for all roles, manage = owner)
    // ---------------------------------------------------------------------
    Route::middleware('role:owner')->group(function () {
        Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
        Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
        Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
        Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::put('/services/{service}/price', [ServiceController::class, 'updatePrice'])->name('services.price.update');
        Route::post('/services/{service}/toggle', [ServiceController::class, 'toggle'])->name('services.toggle');
        Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');
        Route::get('/sop/{sopTemplate}/edit', [SopController::class, 'edit'])->name('sop.edit');
        Route::put('/sop/{sopTemplate}', [SopController::class, 'update'])->name('sop.update');
    });

    // ---------------------------------------------------------------------
    // Inventory (read: owner, operator, finance; mutation: owner, finance)
    // ---------------------------------------------------------------------
    Route::middleware('role:owner,operator,finance')->group(function () {
        Route::get('/materials', [MaterialController::class, 'index'])->name('materials.index');
        Route::get('/materials/{material}', [MaterialController::class, 'show'])->whereNumber('material')->name('materials.show');
        Route::get('/inventory/movements', [MaterialController::class, 'movements'])->name('inventory.movements');
    });
    Route::middleware('role:owner,finance')->group(function () {
        Route::get('/materials/create', [MaterialController::class, 'create'])->name('materials.create');
        Route::post('/materials', [MaterialController::class, 'store'])->name('materials.store');
        Route::get('/materials/{material}/edit', [MaterialController::class, 'edit'])->whereNumber('material')->name('materials.edit');
        Route::put('/materials/{material}', [MaterialController::class, 'update'])->whereNumber('material')->name('materials.update');
        Route::post('/materials/{material}/toggle', [MaterialController::class, 'toggle'])->whereNumber('material')->name('materials.toggle');
        Route::post('/materials/{material}/purchase', [MaterialController::class, 'purchase'])->whereNumber('material')->name('materials.purchase');
        Route::post('/materials/{material}/adjust', [MaterialController::class, 'adjust'])->whereNumber('material')->name('materials.adjust');

        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::post('/suppliers/{supplier}/toggle', [SupplierController::class, 'toggle'])->name('suppliers.toggle');
    });

    // ---------------------------------------------------------------------
    // Finance (owner, finance)
    // ---------------------------------------------------------------------
    Route::middleware('role:owner,finance')->group(function () {
        Route::post('/orders/{order}/payments', [PaymentController::class, 'store'])->name('orders.payments.store');
        Route::post('/orders/{order}/refunds', [PaymentController::class, 'refund'])->name('orders.refunds.store');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payment-submissions', [PaymentSubmissionAdminController::class, 'index'])->name('payment-submissions.index');
        Route::get('/payment-submissions/{submission}/proof', [PaymentSubmissionAdminController::class, 'proof'])->name('payment-submissions.proof');
        Route::post('/payment-submissions/{submission}/verify', [PaymentSubmissionAdminController::class, 'verify'])->name('payment-submissions.verify');
        Route::post('/payment-submissions/{submission}/reject', [PaymentSubmissionAdminController::class, 'reject'])->name('payment-submissions.reject');
        Route::get('/payments/{payment}/proof', [PaymentController::class, 'proof'])->name('payments.proof');

        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::get('/expenses/{expense}/receipt', [ExpenseController::class, 'receipt'])->name('expenses.receipt');

        Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
        Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
        Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
        Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
        Route::put('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
        Route::post('/assets/{asset}/toggle', [AssetController::class, 'toggle'])->name('assets.toggle');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/analytics', [ReportController::class, 'analytics'])->name('reports.analytics');
        Route::get('/reports/cash-flow', [ReportController::class, 'cashFlow'])->name('reports.cash-flow');
        Route::get('/reports/profit-loss', [ReportController::class, 'profitLoss'])->name('reports.profit-loss');
        Route::get('/reports/cogs', [ReportController::class, 'cogs'])->name('reports.cogs');
        Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
        Route::get('/reports/expenses', [ReportController::class, 'expenses'])->name('reports.expenses');
        Route::get('/reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
        Route::get('/reports/balance-sheet', [ReportController::class, 'balanceSheet'])->name('reports.balance-sheet');
        Route::get('/reports/export/{report}/{format}', [ReportController::class, 'export'])->name('reports.export');
    });

    // ---------------------------------------------------------------------
    // Marketing (owner, marketing)
    // ---------------------------------------------------------------------
    Route::middleware('role:owner,marketing')->group(function () {
        Route::get('/marketing/insights', [MarketingInsightController::class, 'index'])->name('marketing.insights');
        Route::get('/marketing/contents', [MarketingContentController::class, 'index'])->name('marketing.contents.index');
        Route::get('/marketing/contents/create', [MarketingContentController::class, 'create'])->name('marketing.contents.create');
        Route::post('/marketing/contents', [MarketingContentController::class, 'store'])->name('marketing.contents.store');
        Route::get('/marketing/contents/{content}/edit', [MarketingContentController::class, 'edit'])->name('marketing.contents.edit');
        Route::put('/marketing/contents/{content}', [MarketingContentController::class, 'update'])->name('marketing.contents.update');
        Route::delete('/marketing/contents/{content}', [MarketingContentController::class, 'destroy'])->name('marketing.contents.destroy');
        Route::get('/marketing/contents/{content}/file', [MarketingContentController::class, 'file'])->name('marketing.contents.file');
    });

    // ---------------------------------------------------------------------
    // Owner only: users, settings, audit log
    // ---------------------------------------------------------------------
    Route::middleware('role:owner')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::put('/settings/opening-balance', [SettingController::class, 'updateOpeningBalance'])->name('settings.opening-balance.update');

        Route::get('/activity-log', [ActivityLogController::class, 'index'])->name('activity.index');
    });
});

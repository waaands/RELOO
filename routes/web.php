<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\MeetingPointController;
use App\Http\Controllers\Admin\ModerationAppealController as AdminModerationAppealController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductModerationController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\MessageReportController;
use App\Http\Controllers\ModerationAppealController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderHistoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SellerOrderController;
use App\Http\Controllers\SellerStoreController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('marketplace')->group(function (): void {
    Route::get('/', [CatalogController::class, 'home'])->name('home');
    Route::get('/products', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/products/{product:slug}', [CatalogController::class, 'show'])->withTrashed()->name('products.show');
    Route::get('/sellers/{user}', [SellerStoreController::class, 'show'])->whereNumber('user')->name('sellers.show');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', fn () => view('auth.verify-email'))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->intended(route('home'))->with('success', 'Email kampus berhasil diverifikasi.');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('home'));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Tautan verifikasi baru telah dikirim.');
    })->middleware('throttle:6,1')->name('verification.send');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::middleware('user')->group(function (): void {
        Route::prefix('/my/notifications')->name('notifications.')->group(function (): void {
            Route::get('/updates', [NotificationController::class, 'poll'])->name('poll');
            Route::post('/{notification}/read', [NotificationController::class, 'read'])->name('read');
            Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
        });
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        Route::get('/my/feedback', [FeedbackController::class, 'index'])->name('feedback.index');
        Route::get('/my/feedback/create', [FeedbackController::class, 'create'])->name('feedback.create');
        Route::post('/my/feedback', [FeedbackController::class, 'store'])->name('feedback.store');
        Route::get('/my/feedback/{feedback}', [FeedbackController::class, 'show'])->name('feedback.show');
        Route::get('/my/feedback/{feedback}/attachments/{attachment}', [FeedbackController::class, 'attachment'])->name('feedback.attachments.show');

        Route::get('/my/products/{product:slug}/appeal', [ModerationAppealController::class, 'create'])->withTrashed()->name('appeals.create');
        Route::post('/my/products/{product:slug}/appeal', [ModerationAppealController::class, 'store'])->withTrashed()->name('appeals.store');
        Route::get('/my/appeals/{appeal}/evidence', [ModerationAppealController::class, 'evidence'])->name('appeals.evidence.show');
        Route::middleware('verified')->group(function (): void {
            Route::get('/my/conversations', [ConversationController::class, 'index'])->name('conversations.index');
            Route::get('/my/conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
            Route::get('/my/conversations/{conversation}/updates', [ConversationController::class, 'updates'])->name('conversations.updates');
            Route::post('/my/conversations/{conversation}/messages', [ConversationController::class, 'storeMessage'])->name('conversations.messages.store');
            Route::get('/my/conversations/{conversation}/messages/{message}/image', [ConversationController::class, 'messageImage'])->name('conversations.messages.image');
            Route::get('/my/conversations/{conversation}/messages/{message}/report', [MessageReportController::class, 'create'])->name('conversations.messages.report.create');
            Route::post('/my/conversations/{conversation}/messages/{message}/report', [MessageReportController::class, 'store'])->name('conversations.messages.report.store');
            Route::post('/products/{product}/conversations', [ConversationController::class, 'start'])->name('conversations.start');
            Route::get('/products/{product:slug}/buy', [CheckoutController::class, 'direct'])->name('products.buy');
            Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
            Route::get('/my/orders/checkout-result', [CheckoutController::class, 'result'])->name('orders.checkout-result');
            Route::get('/my/orders', [OrderHistoryController::class, 'index'])->name('orders.index');
            Route::get('/my/orders/{order}', [OrderHistoryController::class, 'show'])->name('orders.show');
            Route::post('/my/orders/{order}/conversation', [OrderHistoryController::class, 'openConversation'])->name('orders.conversation');
            Route::patch('/my/orders/{order}/status', [OrderHistoryController::class, 'updateStatus'])->name('orders.update-status');

            Route::get('/my/sales', [SellerOrderController::class, 'index'])->name('seller.orders.index');
            Route::get('/my/sales/{order}', [SellerOrderController::class, 'show'])->name('seller.orders.show');
            Route::post('/my/sales/{order}/conversation', [SellerOrderController::class, 'openConversation'])->name('seller.orders.conversation');
            Route::patch('/my/sales/{order}/status', [SellerOrderController::class, 'updateStatus'])->name('seller.orders.update-status');

            Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
            Route::post('/cart/items/{product}', [CartController::class, 'store'])->name('cart.items.store');
            Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->name('cart.items.update');
            Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->name('cart.items.destroy');

            Route::get('/my/products', [ProductController::class, 'index'])->name('my-products.index');
            Route::get('/my/products/create', [ProductController::class, 'create'])->name('my-products.create');
            Route::post('/my/products', [ProductController::class, 'store'])->name('my-products.store');
            Route::get('/my/products/{product:slug}/edit', [ProductController::class, 'edit'])->name('my-products.edit');
            Route::put('/my/products/{product:slug}', [ProductController::class, 'update'])->name('my-products.update');
            Route::delete('/my/products/{product:slug}', [ProductController::class, 'destroy'])->name('my-products.destroy');
        });
    });
});

Route::get('/admin', [DashboardController::class, 'index'])->middleware(['auth', 'admin'])->name('admin.dashboard');
Route::get('/admin/products', [AdminProductController::class, 'index'])->middleware(['auth', 'admin'])->name('admin.products.index');
Route::get('/admin/products/{product}', [AdminProductController::class, 'show'])->middleware(['auth', 'admin'])->withTrashed()->name('admin.products.show');
Route::post('/admin/products/{product}/moderate', [ProductModerationController::class, 'moderate'])->middleware(['auth', 'admin'])->name('admin.products.moderate');
Route::delete('/admin/products/{product}/remove', [ProductModerationController::class, 'removeFromPublic'])->middleware(['auth', 'admin'])->name('admin.products.remove');
Route::get('/admin/products/{product}/delete', [ProductModerationController::class, 'confirmPermanentDelete'])
    ->middleware(['auth', 'admin'])->withTrashed()->name('admin.products.confirm-delete');
Route::delete('/admin/products/{product}', [ProductModerationController::class, 'destroyPermanently'])
    ->middleware(['auth', 'admin'])->withTrashed()->name('admin.products.destroy');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/meeting-points', [MeetingPointController::class, 'index'])->name('meeting-points.index');
    Route::get('/meeting-points/create', [MeetingPointController::class, 'create'])->name('meeting-points.create');
    Route::post('/meeting-points', [MeetingPointController::class, 'store'])->name('meeting-points.store');
    Route::get('/meeting-points/{meetingPoint}/edit', [MeetingPointController::class, 'edit'])->name('meeting-points.edit');
    Route::put('/meeting-points/{meetingPoint}', [MeetingPointController::class, 'update'])->name('meeting-points.update');
    Route::delete('/meeting-points/{meetingPoint}', [MeetingPointController::class, 'destroy'])->name('meeting-points.destroy');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{order}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');
    Route::get('/feedback', [AdminFeedbackController::class, 'index'])->name('feedback.index');
    Route::get('/feedback/{feedback}', [AdminFeedbackController::class, 'show'])->name('feedback.show');
    Route::get('/feedback/{feedback}/attachments/{attachment}', [AdminFeedbackController::class, 'attachment'])->name('feedback.attachments.show');
    Route::get('/feedback/{feedback}/reported-image', [AdminFeedbackController::class, 'reportedImage'])->name('feedback.reported-image');
    Route::patch('/feedback/{feedback}', [AdminFeedbackController::class, 'update'])->name('feedback.update');

    Route::get('/appeals', [AdminModerationAppealController::class, 'index'])->name('appeals.index');
    Route::get('/appeals/{appeal}', [AdminModerationAppealController::class, 'show'])->name('appeals.show');
    Route::get('/appeals/{appeal}/evidence', [AdminModerationAppealController::class, 'evidence'])->name('appeals.evidence.show');
    Route::patch('/appeals/{appeal}', [AdminModerationAppealController::class, 'update'])->name('appeals.update');

});

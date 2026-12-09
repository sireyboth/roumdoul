<?php

use App\Http\Controllers\InvitationEditorController;
use App\Http\Controllers\InvitationPreviewController;
use App\Http\Controllers\InvitationRsvpController;
use App\Http\Controllers\InvitationShowController;
use App\Http\Controllers\InvitationTemplateDemoController;
use App\Http\Controllers\LocaleSwitchController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\OpenEditorFirst;
use App\Livewire\Pages\AboutPage;
use App\Livewire\Pages\Auth\LoginPage;
use App\Livewire\Pages\Auth\RegisterPage;
use App\Livewire\Pages\CheckoutPage;
use App\Livewire\Pages\ContactPage;
use App\Livewire\Pages\Dashboard\DashboardPage;
use App\Livewire\Pages\Dashboard\InvitationManagePage;
use App\Livewire\Pages\Dashboard\OrderDetailPage;
use App\Livewire\Pages\Dashboard\ProfilePage;
use App\Livewire\Pages\FeedbackPage;
use App\Livewire\Pages\HomePage;
use App\Livewire\Pages\OrderConfirmationPage;
use App\Livewire\Pages\PrivacyPolicyPage;
use App\Livewire\Pages\ServiceDetailPage;
use App\Livewire\Pages\ShopPage;
use App\Livewire\Pages\TermsPage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', HomePage::class)->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/lang/{locale}', LocaleSwitchController::class)->whereIn('locale', ['km', 'en'])->name('locale.switch');

Route::get('/shop', ShopPage::class)->name('shop');
Route::get('/shop/{category:slug}', ShopPage::class)->name('shop.category');
Route::get('/service/{service:slug}', ServiceDetailPage::class)->name('service.show');

// One page for cart + checkout; /cart stays as an alias so old links keep working.
Route::get('/checkout', CheckoutPage::class)->name('checkout');
Route::redirect('/cart', '/checkout')->name('cart');

Route::get('/about', AboutPage::class)->name('about');
Route::get('/contact', ContactPage::class)->name('contact');
Route::get('/feedback', FeedbackPage::class)->middleware('throttle:20,1')->name('feedback');
Route::get('/privacy', PrivacyPolicyPage::class)->name('privacy');
Route::get('/terms', TermsPage::class)->name('terms');

// Guest-facing invitation pages are always Khmer, whatever language the visitor chose.
Route::middleware('guest.locale')->group(function () {
    Route::get('/templates/{template:slug}/demo', InvitationTemplateDemoController::class)->name('templates.demo');
    // review any template file without an admin row: /demo/wedding/{name}, /demo/birthday ...
    Route::get('/demo/{path}', [InvitationTemplateDemoController::class, 'file'])
        ->where('path', '[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*')
        ->name('templates.demo.file');
    // A guest's link: /i/{code} — one short random code per guest (InvitationRecipient::newToken()).
    // Throttled per IP so codes can't be guessed by trying many.
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/i/{recipient:token}', InvitationShowController::class)->name('invitation.show');
        // Links sent before the short URLs: /invite/{slug}/{code} redirects to /i/{code}.
        Route::get('/invite/{invitation:slug}/{recipient:token}', [InvitationShowController::class, 'legacy'])->name('invitation.show.legacy');
    });
    Route::post('/i/{recipient:token}/rsvp', InvitationRsvpController::class)
        ->middleware('throttle:20,1')
        ->name('invitation.rsvp');
});

Route::middleware('guest:customer')->group(function () {
    Route::get('/register', RegisterPage::class)->name('register');
    Route::get('/login', LoginPage::class)->name('login');
});

Route::middleware('auth:customer')->group(function () {
    Route::get('/dashboard', DashboardPage::class)->name('dashboard');
    Route::get('/dashboard/profile', ProfilePage::class)->name('dashboard.profile');
    Route::get('/dashboard/invitations/{invitation}', InvitationManagePage::class)->middleware(OpenEditorFirst::class)->name('dashboard.invitations.show');
    // The step-by-step editor and the small JSON endpoints it uses (autosave, uploads, publish, guest links)
    Route::get('/dashboard/invitations/{invitation}/edit', [InvitationEditorController::class, 'show'])->name('dashboard.invitations.editor');
    Route::middleware('throttle:240,1')->group(function () {
        Route::patch('/dashboard/invitations/{invitation}/edit/values', [InvitationEditorController::class, 'values'])->name('dashboard.invitations.editor.values');
        Route::post('/dashboard/invitations/{invitation}/edit/publish', [InvitationEditorController::class, 'publish'])->name('dashboard.invitations.editor.publish');
        Route::get('/dashboard/invitations/{invitation}/edit/guests', [InvitationEditorController::class, 'guests'])->name('dashboard.invitations.editor.guests');
        Route::post('/dashboard/invitations/{invitation}/edit/guests', [InvitationEditorController::class, 'addGuest']);
        Route::delete('/dashboard/invitations/{invitation}/edit/guests/{recipient}', [InvitationEditorController::class, 'removeGuest'])->whereNumber('recipient');
    });
    Route::middleware('throttle:90,1')->group(function () {
        Route::post('/dashboard/invitations/{invitation}/edit/upload', [InvitationEditorController::class, 'upload'])->name('dashboard.invitations.editor.upload');
        Route::post('/dashboard/invitations/{invitation}/edit/audio', [InvitationEditorController::class, 'audio'])->name('dashboard.invitations.editor.audio');
    });
    Route::get('/dashboard/invitations/{invitation}/preview', InvitationPreviewController::class)->middleware('guest.locale')->name('dashboard.invitations.preview');
    Route::get('/dashboard/orders/{order}', OrderDetailPage::class)->name('dashboard.orders.show');
    Route::get('/order/{order}/confirmation', OrderConfirmationPage::class)->name('order.confirmation');

    Route::post('/logout', function () {
        Auth::guard('customer')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect('/');
    })->name('logout');
});

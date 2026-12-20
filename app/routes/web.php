<?php

use App\Http\Controllers\AccessController as Access;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MediaController as Media;
use App\Http\Controllers\Member;
use App\Http\Controllers\PortalLanguage;
use App\Http\Controllers\PostController as Post;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SiteLanguage;
use App\Http\Controllers\TranslationController;
use App\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

Route::get('/storage/{path}', fn () => abort(403))->where('path', '.*');
Route::get('/published-media/{id}/{variant?}', [Media::class, 'file'])->whereNumber('id')->where('variant', 'thumb')->name('published-media');
Route::middleware(['guest', PortalLanguage::class])->group(function () {
    Route::view('/login', 'access', ['mode' => 'login'])->name('login');
    Route::view('/verify', 'access', ['mode' => 'verify']);
    Route::view('/forgot', 'access', ['mode' => 'forgot']);
    Route::view('/reset/{token}', 'access', ['mode' => 'reset'])->name('password.reset');
    foreach (['login', 'verify', 'forgot', 'reset'] as $action) {
        Route::post('/'.$action, [Access::class, $action])->middleware('throttle:8,1,'.$action);
    }
});
Route::post('/logout', [Access::class, 'logout'])->middleware('auth');
// PortalLanguage runs before Member so its redirects and messages use the person's language.
Route::middleware(['auth', 'auth.session', PortalLanguage::class, Member::class])->group(function () {
    Route::get('/portal', [Post::class, 'dashboard'])->name('dashboard');
    Route::get('/media/{id}/{variant?}', [Media::class, 'file'])->whereNumber('id')->where('variant', 'thumb');
    Route::get('/portal/account', [AccountController::class, 'index'])->middleware('cache.headers:private;no_store');
    Route::post('/portal/account/language', [AccountController::class, 'language']);
    Route::post('/portal/account/two-factor', [AccountController::class, 'start']);
    Route::post('/portal/account/two-factor/confirm', [AccountController::class, 'confirm'])->middleware('throttle:10,1');
    Route::post('/portal/account/two-factor/cancel', [AccountController::class, 'cancel']);
    Route::post('/portal/account/two-factor/recovery', [AccountController::class, 'recovery'])->middleware('throttle:5,1');
    Route::delete('/portal/account/two-factor', [AccountController::class, 'disable'])->middleware('throttle:5,1');
    Route::get('/portal/translations', [TranslationController::class, 'index'])->middleware('cache.headers:private;no_store');
    Route::post('/portal/translations', [TranslationController::class, 'save']);
    Route::post('/portal/translations/approve', [TranslationController::class, 'approve']);
    Route::post('/portal/translations/reject', [TranslationController::class, 'reject']);
    Route::get('/portal/translations/csv', [TranslationController::class, 'export']);
    Route::post('/portal/translations/csv', [TranslationController::class, 'import'])->middleware('throttle:10,1');
    Route::view('/portal/guide', 'guide')->middleware('cache.headers:private;no_store');
    Route::get('/portal/library', [Media::class, 'index']);
    Route::post('/portal/library', [Media::class, 'upload'])->middleware('throttle:30,1');
    Route::patch('/portal/library/{id}', [Media::class, 'update'])->whereNumber('id');
    Route::delete('/portal/library/{id}', [Media::class, 'destroy'])->whereNumber('id');
    Route::post('/portal/library/{id}/revoke', [Media::class, 'revoke'])->whereNumber('id');
    Route::get('/portal/to-translate', [Post::class, 'toTranslate'])->middleware('cache.headers:private;no_store');
    Route::get('/portal/new', [Post::class, 'create']);
    Route::post('/portal/posts', [Post::class, 'store']);
    Route::get('/portal/activities', [Post::class, 'activities']);
    Route::get('/portal/posts/{id}', [Post::class, 'edit']);
    Route::get('/portal/posts/{id}/preview', [Post::class, 'preview']);
    Route::post('/portal/posts/{id}', [Post::class, 'save']);
    Route::delete('/portal/posts/{id}', [Post::class, 'destroy'])->whereNumber('id');
    Route::post('/portal/posts/{id}/draft', [Post::class, 'draft'])->whereNumber('id');
    Route::post('/portal/posts/{id}/submit', [Post::class, 'submit']);
    Route::middleware(Member::class.':admin')->group(function () {
        Route::post('/portal/posts/{id}/withdraw', [Post::class, 'withdraw']);
        Route::get('/portal/maintenance', [MaintenanceController::class, 'index']);
        Route::post('/portal/maintenance/scan', [MaintenanceController::class, 'scan'])->middleware('throttle:6,1');
        Route::post('/portal/maintenance/platforms', [MaintenanceController::class, 'platform']);
        Route::post('/portal/maintenance/{id}', [MaintenanceController::class, 'update'])->whereNumber('id');
        Route::get('/portal/reports/{type}', [Post::class, 'report'])->whereIn('type', ['usage', 'inventory']);
        Route::get('/people', [Access::class, 'people']);
        Route::post('/people', [Access::class, 'invite'])->middleware('throttle:20,1');
        Route::post('/people/{user}/schools', [Access::class, 'addSchool']);
        Route::delete('/people/{user}/schools/{school}', [Access::class, 'removeSchool'])->whereNumber('school');
        Route::post('/people/{user}/role', [Access::class, 'role']);
        Route::post('/people/{user}/languages', [Access::class, 'languages']);
        Route::post('/people/{user}/disable', [Access::class, 'disable']);
        Route::post('/people/{user}/enable', [Access::class, 'enable']);
        Route::post('/people/{user}/two-factor-reset', [Access::class, 'resetTwoFactor']);
        Route::post('/people/{user}/resend', [Access::class, 'resend'])->middleware('throttle:10,1');
        Route::delete('/people/{user}', [Access::class, 'destroy']);
        Route::get('/portal/settings', [SettingsController::class, 'index']);
        Route::post('/portal/settings', [SettingsController::class, 'update']);
        Route::post('/portal/settings/security', [SettingsController::class, 'security']);
        Route::post('/portal/settings/media', [SettingsController::class, 'media']);
        Route::post('/portal/settings/test', [SettingsController::class, 'test'])->middleware('throttle:5,1');
        Route::post('/portal/posts/{id}/decision', [Post::class, 'decide']);
    });
});
// Visitor pages: English at the root, every other language under its own prefix (/tr/...). SiteLanguage refuses disabled languages.
$visitorPages = function (): void {
    Route::get('/', [Post::class, 'home']);
    Route::get('/site-information', function (): View {
        $sections = config('institution.sections');
        abort_if(empty($sections), 404);

        return view('information', ['sections' => $sections, 'alternates' => collect(Language::enabled())->mapWithKeys(fn ($code) => [$code => Language::prefix($code).'/site-information'])]);
    });
    Route::get('/{kind}/{slug}', [Post::class, 'read'])->where('kind', 'activities|news');
    Route::get('/resources/{kind}/{slug}', [Post::class, 'read'])->where('kind', 'guidebook|course|padlet');
};
Route::middleware([SiteLanguage::class, 'cache.headers:private;no_store'])->group($visitorPages);
Route::prefix('{lang}')->where(['lang' => implode('|', array_diff(array_keys(config('app.locales')), ['en']))])
    ->middleware([SiteLanguage::class, 'cache.headers:private;no_store'])->group($visitorPages);

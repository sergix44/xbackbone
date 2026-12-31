<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use XBB\Http\Controllers\ExportController;
use XBB\Http\Controllers\IntegrationController;
use XBB\Http\Controllers\OembedController;
use XBB\Http\Controllers\ResourceController;
use XBB\Http\Middleware\EnsureResourceAccessible;
use XBB\Http\Middleware\IsolateUploadedContent;
use XBB\Http\Middleware\ServeSocialEmbed;
use XBB\Livewire\Admin\Settings;
use XBB\Livewire\Dashboard;
use XBB\Livewire\Integrations;
use XBB\Livewire\Preview;
use XBB\Livewire\User\Profile;
use XBB\Models\Resource;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::redirect('/', '/dashboard');

Route::group(['middleware' => ['auth', 'verified']], static function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');
    Route::livewire('integrations', Integrations::class)->name('integrations');
    Route::get('integrations/sharex', [IntegrationController::class, 'shareX'])->name('integrations.sharex');
    Route::get('integrations/xerahs', [IntegrationController::class, 'xerahs'])->name('integrations.xerahs');
    Route::get('integrations/ishare', [IntegrationController::class, 'ishare'])->name('integrations.ishare');
    Route::get('integrations/cli', [IntegrationController::class, 'cli'])->name('integrations.cli');
    Route::get('integrations/kde', [IntegrationController::class, 'kde'])->name('integrations.kde');
    Route::get('integrations/macos', [IntegrationController::class, 'macos'])->name('integrations.macos');
    Route::livewire('settings/{tab?}', Settings::class)->name('admin.settings')
        ->whereIn('tab', ['general', 'users', 'statistics', 'activity', 'updates'])
        ->can('administrate');
    Route::get('profile/export/download', [ExportController::class, 'download'])->name('user.profile.export');
    Route::livewire('profile/{tab?}', Profile::class)->name('user.profile')
        ->whereIn('tab', ['profile', 'tokens', 'passkeys', 'activity', 'export', 'delete']);
    Route::livewire('profile/two-factor', Profile::class)->name('user.profile.two-factor')
        ->defaults('tab', 'two-factor')
        ->middleware('password.confirm');
});

Route::get('delete/{resource:code}', [ResourceController::class, 'delete'])->name('resource.delete')->middleware('signed');

// Temporary signed URL: ScreenCloud installs the uploader plugin directly from the pasted link.
Route::get('integrations/screencloud/{user}', [IntegrationController::class, 'screenCloud'])->name('integrations.screencloud')->middleware('signed');

// Registered before the single-segment preview route below so it is not captured as a resource code.
Route::get('oembed', [OembedController::class, 'show'])->name('oembed');

Route::middleware([EnsureResourceAccessible::class, ServeSocialEmbed::class])->group(static function () {
    Route::middleware(IsolateUploadedContent::class)->group(static function () {
        Route::get('raw/{resource:code}.{ext}', [ResourceController::class, 'raw'])->name('raw.ext');
        Route::get('raw/{resource:code}', [ResourceController::class, 'raw'])->name('raw');
        Route::get('download/{resource:code}.{ext}', [ResourceController::class, 'download'])->name('download.ext');
        Route::get('download/{resource:code}', [ResourceController::class, 'download'])->name('download');
        Route::get('thumbnail/{resource:code}', [ResourceController::class, 'thumbnail'])->name('thumbnail');
    });
    Route::livewire('{resource:code}.{ext}', Preview::class)->name('preview.ext');
    Route::livewire('{resource:code}', Preview::class)->name('preview');
});

/*
 * Legacy URL fallback. Old XBackBone links were /{userCode}/{code}[.ext] for the preview page, and
 * /{userCode}/{code}/raw[.ext] or /{userCode}/{code}/download for the file itself; resources imported
 * from a legacy instance keep their original code in `legacy_code`. Registered as the framework
 * fallback so it can never shadow a real route (e.g. Scramble's `docs/api`) regardless of route
 * registration order, and only handles the old links nothing else matched, permanently redirecting
 * them to the current URL of the same kind.
 */
Route::fallback(static function (Request $request) {
    // API 404s must keep their own (JSON) shape; never treat them as legacy links.
    abort_if($request->is('api/*'), 404);

    $isLegacyLink = preg_match(
        '~^[^/]+/(?<code>[^/]+)(?:/(?<route>raw|download)(?:\.(?<ext>[^/]+))?)?$~',
        $request->decodedPath(),
        $link
    );

    abort_unless($isLegacyLink === 1, 404);

    $resource = Resource::query()
        ->where('legacy_code', pathinfo($link['code'], PATHINFO_FILENAME))
        ->firstOrFail();

    $route = $link['route'] ?? 'preview';

    return isset($link['ext'])
        ? redirect()->route("{$route}.ext", ['resource' => $resource->code, 'ext' => $link['ext']], 301)
        : redirect()->route($route, ['resource' => $resource->code], 301);
})->name('legacy.redirect');

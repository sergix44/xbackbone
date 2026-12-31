<?php

use XBB\Http\Controllers\Api\V1\DeleteController;
use XBB\Http\Controllers\Api\V1\UploadController;

Route::post('upload', UploadController::class)->name('upload')->middleware('abilities:resource:upload');
Route::delete('resources/{resource:code}', DeleteController::class)->name('resources.destroy')->middleware('abilities:resource:delete');

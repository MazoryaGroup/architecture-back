<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;
use App\Http\Controllers\Admin\ClientProjectFileDownloadController;


Route::get('/', function () {
    return view('welcome');
});


Route::get(
    '/admin/client-project-files/{file}/download',
    ClientProjectFileDownloadController::class
)
    ->middleware('auth:web')
    ->whereNumber('file')
    ->name('admin.project-files.download');

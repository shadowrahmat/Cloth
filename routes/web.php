<?php

use Illuminate\Support\Facades\Route;

// SPA Fallback Route - Catches all non-API and non-storage routes and serves the Vue application
Route::view('/{any}', 'app')->where('any', '^(?!api|storage).*$');

// Root fallback
Route::view('/', 'app');

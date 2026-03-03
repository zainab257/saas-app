<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
| The SPA frontend handles all routing. This catch-all serves the Vue app.
*/

// In development, the Vue SPA runs on its own Vite dev server (localhost:5173).
// Laravel only serves the API. This route is only needed for production
// when the built Vue app is served by Laravel.
if (app()->environment('production')) {
    Route::get('/{any?}', function () {
        return view('app');
    })->where('any', '.*');
}

<?php

use Illuminate\Support\Facades\Route;

// সব পেজ Vue Router সামলায়
Route::view('/{any?}', 'app')->where('any', '^(?!api).*$');

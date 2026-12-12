<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/who-is-huy', function () {
    return 'Huy is a';
});

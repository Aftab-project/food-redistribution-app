<?php

use Illuminate\Support\Facades\Route;

// Test-only route, used to check that module routes and views are loaded.
Route::get('/example-module', fn () => view('example::hello'));

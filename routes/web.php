<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('dispatcher::dashboard'))->name('home');

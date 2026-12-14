<?php

use Illuminate\Support\Facades\Route;

Route::prefix('kasiev/driver')->name('kasiev.driver.')->group(function () {
    Route::view('/', 'kasiev-driver.pages.showcase')->name('index');
    Route::view('showcase', 'kasiev-driver.pages.showcase')->name('showcase');
    Route::view('sign-in', 'kasiev-driver.pages.sign-in')->name('sign-in');
    Route::view('home', 'kasiev-driver.pages.home')->name('home');
    Route::view('payments', 'kasiev-driver.pages.payments')->name('payments');
    Route::view('lease', 'kasiev-driver.pages.lease')->name('lease');
    Route::view('alerts', 'kasiev-driver.pages.alerts')->name('alerts');
    Route::view('help', 'kasiev-driver.pages.help')->name('help');
});

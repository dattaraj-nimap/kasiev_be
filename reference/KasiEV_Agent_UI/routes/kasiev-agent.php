<?php

use Illuminate\Support\Facades\Route;

Route::prefix('kasiev/agent')->name('kasiev.agent.')->group(function () {
    Route::view('/', 'kasiev-agent.pages.sign-in')->name('index');
    Route::view('sign-in', 'kasiev-agent.pages.sign-in')->name('sign-in');
    Route::view('summary', 'kasiev-agent.pages.summary')->name('summary');
    Route::view('collections', 'kasiev-agent.pages.collections')->name('collections');
    Route::view('alerts', 'kasiev-agent.pages.alerts')->name('alerts');
    Route::view('help', 'kasiev-agent.pages.help')->name('help');
    Route::view('driver-detail', 'kasiev-agent.pages.driver-detail')->name('driver-detail');
});

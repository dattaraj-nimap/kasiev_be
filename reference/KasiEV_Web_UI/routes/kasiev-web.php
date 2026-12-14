<?php

use Illuminate\Support\Facades\Route;

Route::prefix('kasiev/web')->name('kasiev.web.')->group(function () {
    Route::view('/', 'kasiev-web.pages.overview')->name('index');
    Route::view('overview', 'kasiev-web.pages.overview')->name('overview');
    Route::view('sign-in', 'kasiev-web.pages.sign-in')->name('sign-in');
    Route::view('password-reset', 'kasiev-web.pages.password-reset')->name('password-reset');
    Route::view('agent-application', 'kasiev-web.pages.agent-application')->name('agent-application');
    Route::view('driver-application', 'kasiev-web.pages.driver-application')->name('driver-application');
    Route::view('dashboard', 'kasiev-web.pages.dashboard')->name('dashboard');
    Route::view('reports', 'kasiev-web.pages.reports')->name('reports');
    Route::view('access-control', 'kasiev-web.pages.access-control')->name('access-control');
    Route::view('notifications', 'kasiev-web.pages.notifications')->name('notifications');
    Route::view('agents', 'kasiev-web.pages.agents')->name('agents');
    Route::view('vehicles', 'kasiev-web.pages.vehicles')->name('vehicles');
    Route::view('quotes', 'kasiev-web.pages.quotes')->name('quotes');
    Route::view('sales', 'kasiev-web.pages.sales')->name('sales');
    Route::view('drivers', 'kasiev-web.pages.drivers')->name('drivers');
    Route::view('agreements', 'kasiev-web.pages.agreements')->name('agreements');
    Route::view('handovers', 'kasiev-web.pages.handovers')->name('handovers');
    Route::view('installments', 'kasiev-web.pages.installments')->name('installments');
    Route::view('payments', 'kasiev-web.pages.payments')->name('payments');
    Route::view('reconciliation', 'kasiev-web.pages.reconciliation')->name('reconciliation');
    Route::view('arrears', 'kasiev-web.pages.arrears')->name('arrears');
    Route::view('clearance', 'kasiev-web.pages.clearance')->name('clearance');
    Route::view('tracking', 'kasiev-web.pages.tracking')->name('tracking');
    Route::view('geofences', 'kasiev-web.pages.geofences')->name('geofences');
    Route::view('alerts', 'kasiev-web.pages.alerts')->name('alerts');
    Route::view('service', 'kasiev-web.pages.service')->name('service');
    Route::view('support', 'kasiev-web.pages.support')->name('support');
    Route::view('masters', 'kasiev-web.pages.masters')->name('masters');
    Route::view('users', 'kasiev-web.pages.users')->name('users');
    Route::view('audit', 'kasiev-web.pages.audit')->name('audit');
    Route::view('insurance', 'kasiev-web.pages.insurance')->name('insurance');
    Route::view('mileage', 'kasiev-web.pages.mileage')->name('mileage');
    Route::view('battery', 'kasiev-web.pages.battery')->name('battery');
    Route::view('devices', 'kasiev-web.pages.devices')->name('devices');
    Route::view('contracts', 'kasiev-web.pages.contracts')->name('contracts');
});

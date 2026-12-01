<?php

Route::group(['middleware' => 'web', 'prefix' => \Helper::getSubdirectory(), 'namespace' => 'Modules\MultiBrand\Http\Controllers'], function () {
    Route::get('/mailbox/{mailbox_id}/brand', ['uses' => 'SettingsController@edit', 'middleware' => ['auth', 'roles'], 'roles' => ['admin']])->name('multibrand.settings');
    Route::post('/mailbox/{mailbox_id}/brand', ['uses' => 'SettingsController@save', 'middleware' => ['auth', 'roles'], 'roles' => ['admin']]);
});

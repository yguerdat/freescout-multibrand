<?php

Route::group(['middleware' => 'web', 'prefix' => \Helper::getSubdirectory(), 'namespace' => 'Modules\MultiBrand\Http\Controllers'], function () {
    Route::get('/multibrand/mailbox/{mailbox_id}', ['uses' => 'SettingsController@edit', 'middleware' => ['auth', 'roles'], 'roles' => ['admin']])->name('multibrand.settings');
    Route::post('/multibrand/mailbox/{mailbox_id}', ['uses' => 'SettingsController@save', 'middleware' => ['auth', 'roles'], 'roles' => ['admin']]);
});

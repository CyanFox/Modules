<?php

declare(strict_types=1);

use Modules\Core\Http\Controllers\API\V1\SettingsController;
use Modules\Core\Http\Controllers\API\V1\UserController;
use Tether\Server\Http\Controllers\SyncController;

Route::group(['prefix' => 'v1/core', 'as' => 'core.'], function () {
    Route::get('settings/{key}', [SettingsController::class, 'getSetting'])->name('settings.get');
    Route::get('user-settings/{key}', [SettingsController::class, 'getUserSetting'])->middleware('auth:sanctum')->name('user.settings.get');

    Route::group(['middleware' => ['auth:sanctum']], function () {
        Route::get('users/me', [UserController::class, 'me'])->name('users.me');

        Route::group(['prefix' => 'users/me'], function () {
            Route::get('roles', [UserController::class, 'roles'])->name('users.me.roles');
            Route::get('permissions', [UserController::class, 'permissions'])->name('users.me.permissions');
            Route::get('settings', [UserController::class, 'settings'])->name('users.me.settings');
            Route::get('notifications', [UserController::class, 'notifications'])->name('users.me.notifications');
            Route::post('notifications/mark-as-read', [UserController::class, 'markAsRead'])->name('users.me.notifications.mark-as-read');
            Route::post('check-password', [UserController::class, 'checkPassword'])->name('users.me.check-password');
        });

        Route::post('push', [SyncController::class, 'push'])->name('sync.push');
        Route::post('pull', [SyncController::class, 'pull'])->name('sync.pull');
    });

});

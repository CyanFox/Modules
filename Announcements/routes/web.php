<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'admin/announcements', 'as' => 'admin.', 'middleware' => ['auth']], function () {
    Route::livewire('/', 'announcements::admin.list')->name('announcements')->can('admin.announcements');
    Route::livewire('create', 'announcements::admin.create')->name('announcements.create')->can('admin.announcements.create');
    Route::livewire('update/{announcementId}', 'announcements::admin.update')->name('announcements.update')->can('admin.announcements.update');
});

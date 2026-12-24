<?php

declare(strict_types=1);

use Modules\Announcements\Http\Controllers\API\V1\AnnouncementsController;

Route::group(['prefix' => 'v1/admin', 'as' => 'admin.', 'middleware' => ['auth:sanctum', 'api_force_actions']], function () {
    Route::group(['prefix' => 'announcements', 'as' => 'announcements.'], function () {
        Route::get('/', [AnnouncementsController::class, 'getAnnouncements'])->name('all')->can('admin.announcements');
        Route::get('{announcementId}', [AnnouncementsController::class, 'getAnnouncement'])->name('get')->can('admin.announcements');
        Route::post('/', [AnnouncementsController::class, 'createAnnouncement'])->name('create')->can('admin.announcements.create');
        Route::patch('{announcementId}', [AnnouncementsController::class, 'updateAnnouncement'])->name('update')->can('admin.announcements.update');
        Route::delete('{announcementId}', [AnnouncementsController::class, 'deleteAnnouncement'])->name('delete')->can('admin.announcements.delete');
        Route::post('{announcementId}/files', [AnnouncementsController::class, 'addFiles'])->name('files.add')->can('admin.announcements.update');
        Route::delete('{announcementId}/files/{mediaId}', [AnnouncementsController::class, 'deleteFile'])->name('files.delete')->can('admin.announcements.update');
        Route::get('{announcementId}/files/{mediaId}/download', [AnnouncementsController::class, 'downloadFile'])->name('files.download')->can('admin.announcements');
    });
});

<?php

use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Announcements\Models\Announcement;
use Modules\Core\Models\Role;

/**
 * @param  array<model-property<Announcement>, mixed>  $attributes
 */
function makeAnnouncement(array $attributes = []): Announcement
{
    return Announcement::create(array_merge([
        'title' => 'Test Announcement',
        'icon' => 'icon-megaphone',
        'color' => 'info',
        'description' => 'Test description',
        'dismissible' => false,
        'disabled' => false,
    ], $attributes));
}

it('renders successfully', function () {
    $announcement = makeAnnouncement();

    Livewire::test('announcements::admin.update', ['announcementId' => $announcement->id])
        ->assertStatus(200);
});

it('updates an existing announcement without creating a new one', function () {
    $announcement = makeAnnouncement();

    Livewire::test('announcements::admin.update', ['announcementId' => $announcement->id])
        ->set('title', 'Updated Announcement')
        ->set('description', 'Updated description')
        ->call('updateAnnouncement')
        ->assertRedirect(route('admin.announcements'));

    expect($announcement->fresh()->title)->toBe('Updated Announcement')
        ->and($announcement->fresh()->description)->toBe('Updated description');

    expect(Announcement::count())->toBe(1);
});

it('syncs access roles on update', function () {
    $announcement = makeAnnouncement();
    $role = Role::create(['name' => 'test-role', 'guard_name' => 'web']);

    Livewire::test('announcements::admin.update', ['announcementId' => $announcement->id])
        ->set('roles', [$role->id])
        ->call('updateAnnouncement');

    expect($announcement->access()->whereNotNull('role_id')->pluck('role_id')->all())->toBe([$role->id]);
});

it('deletes an existing file via the media library', function () {
    $announcement = makeAnnouncement();
    $announcement->addMedia(UploadedFile::fake()->createWithContent('test.txt', 'file content'))->toMediaCollection('files');

    expect($announcement->fresh()->media)->toHaveCount(1);

    Livewire::test('announcements::admin.update', ['announcementId' => $announcement->id])
        ->call('deleteFile', $announcement->fresh()->media->first()->id, true);

    expect($announcement->fresh()->media)->toHaveCount(0);
});

it('adds new files to the media library on update', function () {
    $announcement = makeAnnouncement();

    $this->actingAs(makeUser());

    Livewire::test('announcements::admin.update', ['announcementId' => $announcement->id])
        ->set('files', [UploadedFile::fake()->createWithContent('new.txt', 'new content')])
        ->call('updateAnnouncement')
        ->assertRedirect(route('admin.announcements'));

    expect($announcement->fresh()->getMedia('files'))->toHaveCount(1);
});

it('shows existing files on the update page', function () {
    $announcement = makeAnnouncement();
    $announcement->addMedia(UploadedFile::fake()->createWithContent('existing.txt', 'existing content'))->toMediaCollection('files');

    $this->actingAs(makeUser());

    Livewire::test('announcements::admin.update', ['announcementId' => $announcement->id])
        ->assertSee('existing.txt');
});

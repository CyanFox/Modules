<?php

use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Announcements\Models\Announcement;
use Modules\Core\Models\Permission;
use Modules\Core\Models\Role;

it('renders successfully', function () {
    Livewire::test('announcements::admin.create')
        ->assertStatus(200);
});

it('creates an announcement', function () {
    $this->actingAs(makeUser());

    Livewire::test('announcements::admin.create')
        ->set('title', 'New Announcement')
        ->set('icon', 'megaphone')
        ->set('color', 'info')
        ->set('description', 'New description')
        ->set('dismissible', true)
        ->call('createAnnouncement')
        ->assertRedirect(route('admin.announcements'));

    $announcement = Announcement::where('title', 'New Announcement')->first();

    expect($announcement)->not->toBeNull();
    expect($announcement->icon)->toBe('icon-megaphone');
    expect($announcement->color)->toBe('info');
    expect($announcement->description)->toBe('New description');
    expect((bool) $announcement->dismissible)->toBeTrue();
    expect((bool) $announcement->disabled)->toBeFalse();
});

it('creates an announcement with access restrictions', function () {
    $role = Role::create(['name' => 'test-role', 'guard_name' => 'web']);
    $permission = Permission::create(['name' => 'test-permission', 'guard_name' => 'web']);
    $user = makeUser();

    $this->actingAs(makeUser());

    Livewire::test('announcements::admin.create')
        ->set('title', 'Restricted Announcement')
        ->set('roles', [$role->id])
        ->set('permissions', [$permission->id])
        ->set('users', [$user->id])
        ->call('createAnnouncement')
        ->assertRedirect(route('admin.announcements'));

    $announcement = Announcement::where('title', 'Restricted Announcement')->first();

    expect($announcement)->not->toBeNull();
    expect($announcement->access()->whereNotNull('role_id')->pluck('role_id')->all())->toBe([$role->id]);
    expect($announcement->access()->whereNotNull('permission_id')->pluck('permission_id')->all())->toBe([$permission->id]);
    expect($announcement->access()->whereNotNull('user_id')->pluck('user_id')->all())->toBe([$user->id]);
});

it('stores uploaded files in the media library', function () {
    $this->actingAs(makeUser());

    Livewire::test('announcements::admin.create')
        ->set('title', 'Files Announcement')
        ->set('files', [
            UploadedFile::fake()->createWithContent('first.txt', 'first content'),
            UploadedFile::fake()->createWithContent('second.txt', 'second content'),
        ])
        ->call('createAnnouncement')
        ->assertRedirect(route('admin.announcements'));

    $announcement = Announcement::where('title', 'Files Announcement')->first();

    expect($announcement->getMedia('files'))->toHaveCount(2);
});

it('shows validation errors for invalid input', function () {
    $this->actingAs(makeUser());

    Livewire::test('announcements::admin.create')
        ->set('color', 'invalid-color')
        ->call('createAnnouncement')
        ->assertHasErrors(['title', 'color']);

    expect(Announcement::count())->toBe(0);
});

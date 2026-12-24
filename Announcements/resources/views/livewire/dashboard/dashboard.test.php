<?php

use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Announcements\Models\Announcement;
use Modules\Core\Models\Permission;
use Modules\Core\Models\Role;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * @param  array<model-property<Announcement>, mixed>  $attributes
 */
function makeDashboardAnnouncement(array $attributes = []): Announcement
{
    return Announcement::create(array_merge([
        'title' => 'Test Announcement',
        'icon' => 'icon-megaphone',
        'color' => 'info',
        'description' => 'Test description',
        'dismissible' => true,
        'disabled' => false,
    ], $attributes));
}

it('renders successfully', function () {
    $this->actingAs(makeUser());

    Livewire::test('announcements::dashboard')
        ->assertStatus(200);
});

it('only shows the dismissed toggle when dismissed announcements exist', function () {
    $this->actingAs(makeUser());
    $announcement = makeDashboardAnnouncement();

    Livewire::test('announcements::dashboard')
        ->assertSee($announcement->title)
        ->assertDontSee(__('announcements::announcements.show_dismissed'));

    Livewire::test('announcements::dashboard')
        ->call('dismissAnnouncement', $announcement->id)
        ->assertRedirect(route('dashboard'));

    Livewire::test('announcements::dashboard')
        ->assertSee(__('announcements::announcements.show_dismissed'))
        ->assertDontSee($announcement->title)
        ->call('toggleShowDismissed')
        ->assertSee(__('announcements::announcements.hide_dismissed'))
        ->assertSee($announcement->title);
});

it('downloads announcement files from the media library', function () {
    $announcement = makeDashboardAnnouncement();
    $announcement->addMedia(UploadedFile::fake()->createWithContent('report.txt', 'file content'))->toMediaCollection('files');

    $this->actingAs(makeUser());

    $mediaId = $announcement->fresh()->media->first()->id;

    $component = Livewire::test('announcements::dashboard')
        ->assertSee('report.txt')
        ->instance();

    expect($component->downloadFile($mediaId))->toBeInstanceOf(BinaryFileResponse::class)
        ->and($component->downloadFile(99999))->toBeNull();
});

it('hides disabled announcements', function () {
    $this->actingAs(makeUser());

    makeDashboardAnnouncement(['title' => 'Hidden Announcement', 'disabled' => true]);
    makeDashboardAnnouncement(['title' => 'Visible Announcement']);

    Livewire::test('announcements::dashboard')
        ->assertDontSee('Hidden Announcement')
        ->assertSee('Visible Announcement');
});

it('hides announcements restricted to other users', function () {
    $this->actingAs(makeUser());

    $announcement = makeDashboardAnnouncement(['title' => 'Restricted Announcement']);
    $announcement->access()->create([
        'user_id' => makeUser()->id,
        'announcement_id' => $announcement->id,
    ]);

    Livewire::test('announcements::dashboard')
        ->assertDontSee('Restricted Announcement');
});

it('shows announcements matching the user permission', function () {
    $user = makeUser([], ['dashboard.test.permission']);
    $permission = Permission::where('name', 'dashboard.test.permission')->first();

    $announcement = makeDashboardAnnouncement(['title' => 'Permission Announcement']);
    $announcement->access()->create([
        'permission_id' => $permission->id,
        'announcement_id' => $announcement->id,
    ]);

    $this->actingAs($user);

    Livewire::test('announcements::dashboard')
        ->assertSee('Permission Announcement');
});

it('shows announcements matching one of the user roles', function () {
    $user = makeUser();
    $role = Role::create(['name' => 'test-role', 'guard_name' => 'web']);
    $user->assignRole($role);

    $announcement = makeDashboardAnnouncement(['title' => 'Role Announcement']);
    $announcement->access()->create([
        'role_id' => $role->id,
        'announcement_id' => $announcement->id,
    ]);

    $this->actingAs($user);

    Livewire::test('announcements::dashboard')
        ->assertSee('Role Announcement');
});

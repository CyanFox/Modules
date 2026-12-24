<?php

use Livewire\Livewire;
use Modules\Announcements\Models\Announcement;

beforeEach(fn () => seedCoreSettings());

/**
 * @param  array<model-property<Announcement>, mixed>  $attributes
 */
function makeListAnnouncement(array $attributes = []): Announcement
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
    $this->actingAs(makeUser([], ['admin.announcements']));

    Livewire::test('announcements::admin.list')
        ->assertStatus(200);
});

it('shows the announcements', function () {
    $this->actingAs(makeUser([], ['admin.announcements']));

    makeListAnnouncement(['title' => 'Release Notes']);
    makeListAnnouncement(['title' => 'Maintenance Window']);

    Livewire::test('announcements::admin.list')
        ->assertSee('Release Notes')
        ->assertSee('Maintenance Window');
});

it('filters the announcements by search', function () {
    $this->actingAs(makeUser([], ['admin.announcements']));

    makeListAnnouncement(['title' => 'alpha-release']);
    makeListAnnouncement(['title' => 'beta-release']);

    Livewire::test('announcements::admin.list')
        ->set('search', 'alpha')
        ->assertSee('alpha-release')
        ->assertDontSee('beta-release');
});

it('shows the create button only with the create permission', function () {
    $this->actingAs(makeUser([], ['admin.announcements']));

    Livewire::test('announcements::admin.list')
        ->assertDontSee(__('announcements::announcements.buttons.create'));

    $this->actingAs(makeUser([], ['admin.announcements', 'admin.announcements.create']));

    Livewire::test('announcements::admin.list')
        ->assertSee(__('announcements::announcements.buttons.create'));
});

it('deletes an announcement when confirmed', function () {
    $this->actingAs(makeUser([], ['admin.announcements', 'admin.announcements.delete']));

    $announcement = makeListAnnouncement();

    Livewire::test('announcements::admin.list')
        ->call('deleteAnnouncement', $announcement->id, true)
        ->assertRedirect();

    expect(Announcement::find($announcement->id))->toBeNull();
});

it('does not delete an announcement without the permission', function () {
    $this->actingAs(makeUser([], ['admin.announcements']));

    $announcement = makeListAnnouncement();

    Livewire::test('announcements::admin.list')
        ->call('deleteAnnouncement', $announcement->id, true);

    expect(Announcement::find($announcement->id))->not->toBeNull();
});

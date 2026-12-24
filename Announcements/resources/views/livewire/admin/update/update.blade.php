<div>
    <x-cf.card :title="__('announcements::announcements.update.title')" hook="admin.announcements.update">
        <form wire:submit="updateAnnouncement">
            <div class="grid md:grid-cols-3 gap-4 mb-4">
                <x-input wire:model="title" label="{{ __('announcements::announcements.title') }}" required />

                <x-input wire:model.live="icon" label="{{ __('announcements::announcements.icon') }}"
                    icon="{{ $icon ? (str_starts_with($icon, 'bi') ? $icon : 'icon-' . $icon) : null }}" required>
                    <x-slot:hint>
                        {!! Blade::render(__('announcements::announcements.icon_hint')) !!}
                    </x-slot:hint>
                </x-input>

                <x-select wire:model.live="color" label="{{ __('announcements::announcements.color') }}" required>
                    <option value="primary">{{ __('announcements::announcements.colors.primary') }}</option>
                    <option value="secondary">{{ __('announcements::announcements.colors.secondary') }}</option>
                    <option value="success">{{ __('announcements::announcements.colors.success') }}</option>
                    <option value="danger">{{ __('announcements::announcements.colors.danger') }}</option>
                    <option value="warning">{{ __('announcements::announcements.colors.warning') }}</option>
                    <option value="info">{{ __('announcements::announcements.colors.info') }}</option>
                    @if ($color)
                        <x-slot:hint>
                            <div class="mt-1">
                                <x-badge
                                    color="{{ $color }}">{{ __('auth::admin.oauth_providers.colors.' . $color) }}</x-badge>
                            </div>
                        </x-slot:hint>
                    @endif
                </x-select>

            </div>

            <div class="mb-4 space-y-4">
                <x-textarea wire:model="description" label="{{ __('announcements::announcements.description') }}"
                    rows="5" />

                <x-file wire:model="files" multiple label="{{ __('announcements::announcements.files') }}" />

                <x-checkbox wire:model="dismissible" label="{{ __('announcements::announcements.dismissible') }}" />

                <x-checkbox wire:model="disabled" label="{{ __('announcements::announcements.disabled') }}" />
            </div>

            <x-card.title>
                {{ __('announcements::announcements.access') }}
            </x-card.title>

            <div class="grid md:grid-cols-3 gap-4 mb-4">
                <x-select.multiple label="{{ __('announcements::announcements.roles') }}" wire:model="roles">
                    @foreach (Modules\Core\Models\Role::all() as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </x-select.multiple>

                <x-select.multiple label="{{ __('announcements::announcements.permissions') }}"
                    wire:model="permissions">
                    @foreach (Modules\Core\Models\Permission::all() as $permission)
                        <option value="{{ $permission->id }}">{{ $permission->name }}</option>
                    @endforeach
                </x-select.multiple>

                <x-select.multiple label="{{ __('announcements::announcements.users') }}" wire:model="users">
                    @foreach (userModel()->all() as $user)
                        <option value="{{ $user->id }}">{{ $user->getDisplayName() }}</option>
                    @endforeach
                </x-select.multiple>

            </div>
            <x-cf.buttons target="updateAnnouncement" :submit-text="__('announcements::announcements.update.buttons.update')" />
        </form>
    </x-cf.card>

    <x-card class="mt-4">
        <x-card.title>
            {{ __('announcements::announcements.files') }}
        </x-card.title>

        <x-table>
            <x-table.header>
                <x-table.header.item>
                    {{ __('announcements::announcements.file_name') }}
                </x-table.header.item>
                <x-table.header.item>
                    {{ __('announcements::announcements.size') }}
                </x-table.header.item>
                <x-table.header.item>
                    {{ __('messages.tables.actions') }}
                </x-table.header.item>
            </x-table.header>
            <x-table.body>
                @foreach ($uploadedFiles as $file)
                    <tr>
                        <x-table.body.item>
                            {{ $file['name'] }}
                        </x-table.body.item>
                        <x-table.body.item>
                            {{ $file['size'] }}
                        </x-table.body.item>
                        <x-table.body.item>
                            <x-button.floating wire:click="deleteFile('{{ $file['id'] }}', false)"
                                loading="deleteFile" size="sm" color="danger">
                                <i class="icon-trash"></i>
                            </x-button.floating>
                        </x-table.body.item>
                    </tr>
                @endforeach
            </x-table.body>
        </x-table>
    </x-card>
</div>

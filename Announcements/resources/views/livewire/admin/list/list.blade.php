<div>
    <div wire:transition>
        <x-cf.card hook="admin.announcements">
            @hook('admin.announcements.table')
                <x-pengutable :configuration="$this" />
            @endhook
        </x-cf.card>
    </div>
</div>

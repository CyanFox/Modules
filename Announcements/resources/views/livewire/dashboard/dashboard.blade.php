<div>
    @if ($hasDismissed)
        <x-link wire:click="toggleShowDismissed" class="text-sm">
            {{ $showDismissed ? __('announcements::announcements.hide_dismissed') : __('announcements::announcements.show_dismissed') }}
        </x-link>
    @endif
    @foreach ($announcements as $announcement)
        @php
            $borderColor = match ($announcement->color) {
                'primary' => 'border-primary',
                'secondary' => 'border-secondary',
                'success' => 'border-success',
                'danger' => 'border-danger',
                'warning' => 'border-warning',
                'info' => 'border-info',
            };

            $files = $announcement
                ->getMedia('files')
                ->map(function ($media) {
                    return [
                        'id' => $media->id,
                        'name' => $media->file_name,
                        'size' => formatFileSize($media->size),
                    ];
                })
                ->toArray();

            $isDismissed = $announcement->dismissed->contains('user_id', auth()->id());

            if ($isDismissed) {
                $borderColor .= ' opacity-50';
            }
        @endphp
        <div class="my-4">
            <x-card class="border-2 rounded-lg {{ $borderColor }}" wire:ignore>
                <div class="md:flex md:justify-between md:items-center">
                    <div class="text-xl flex items-center gap-2">
                        <i class="{{ $announcement->icon }}"></i> {{ $announcement->title }}
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="icon-clock text-xl"></i>
                        <x-core::human-date :date="$announcement->created_at" />

                        @if ($announcement->dismissible)
                            @if ($isDismissed)
                                <i class="icon-rotate-ccw text-success text-xl cursor-pointer"
                                    wire:click="dismissAnnouncement('{{ $announcement->id }}', false)"></i>
                            @else
                                <i class="icon-x text-danger text-xl cursor-pointer"
                                    wire:click="dismissAnnouncement('{{ $announcement->id }}', true)"></i>
                            @endif
                        @endif
                    </div>
                </div>
                @if ($announcement->description)
                    <x-divider />
                    <div class="prose dark:prose-invert max-w-none">
                        {!! str()->markdown(e($announcement->description)) !!}
                    </div>
                @endif
                @if ($files)
                    <x-divider />

                    <div class="overflow-x-auto mt-4">
                        <x-table>
                            <x-table.body>
                                @foreach ($files as $file)
                                    <tr>
                                        <x-table.body.item>
                                            {{ $file['name'] }}
                                        </x-table.body.item>
                                        <x-table.body.item class="flex items-center justify-end gap-4">
                                            {{ $file['size'] }}
                                            <x-button.floating wire:click="downloadFile('{{ $file['id'] }}')"
                                                loading="downloadFile" size="sm">
                                                <i class="icon-download"></i>
                                            </x-button.floating>
                                        </x-table.body.item>
                                    </tr>
                                @endforeach
                            </x-table.body>
                        </x-table>
                    </div>
                @endif
            </x-card>
        </div>
    @endforeach
</div>

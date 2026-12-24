<?php

return [
    'tab_title' => 'Announcements',
    'title' => 'Title',
    'icon' => 'Icon',
    'color' => 'Color',
    'description' => 'Description',
    'dismissible' => 'Dismissible',
    'disabled' => 'Disabled',
    'files' => 'Files',
    'file_name' => 'File Name',
    'size' => 'Size',
    'show_dismissed' => 'Show Dismissed',
    'hide_dismissed' => 'Hide Dismissed',

    'access' => 'Access',
    'roles' => 'Roles',
    'permissions' => 'Permissions',
    'users' => 'Users',

    'icon_hint' => 'All icons can be found at <x-link href="https://lucide.dev/" target="_blank">Lucide Icons</x-link> and <x-link href="https://icons.getbootstrap.com/" target="_blank">Bootstrap Icons</x-link>',

    'colors' => [
        'primary' => 'Primary',
        'secondary' => 'Secondary',
        'success' => 'Success',
        'danger' => 'Danger',
        'warning' => 'Warning',
        'info' => 'Info',
    ],

    'buttons' => [
        'create' => 'Create Announcement',
    ],

    'create' => [
        'tab_title' => 'Create Announcement',
        'title' => 'Create Announcement',

        'buttons' => [
            'create' => 'Create Announcement',
        ],

        'notifications' => [
            'created' => 'Announcement created successfully.',
        ],
    ],

    'update' => [
        'tab_title' => 'Update Announcement',
        'title' => 'Update Announcement',

        'buttons' => [
            'update' => 'Update Announcement',
        ],

        'delete_file' => [
            'title' => 'Delete File',
            'description' => 'Are you sure you want to delete this file? This action cannot be undone.',
            'buttons' => [
                'delete' => 'Delete File',
            ],
        ],

        'notifications' => [
            'updated' => 'Announcement updated successfully.',
            'file_deleted' => 'File deleted successfully.',
        ],
    ],

    'delete' => [
        'title' => 'Delete Announcement',
        'description' => 'Are you sure you want to delete this announcement? This action cannot be undone.',
        'buttons' => [
            'delete' => 'Delete Announcement',
        ],

        'notifications' => [
            'deleted' => 'Announcement deleted successfully.',
        ],
    ],
];

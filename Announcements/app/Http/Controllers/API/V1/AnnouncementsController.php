<?php

namespace Modules\Announcements\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\Request;
use Modules\Announcements\Models\Announcement;
use Spatie\QueryBuilder\QueryBuilder;

#[Group('Admin Announcements')]
class AnnouncementsController extends Controller
{
    #[Endpoint(title: 'Get Announcements', description: 'Supports pagination, filtering and sorting via laravel-query-builder')]
    #[Response(200, 'Announcements retrieved.', examples: ['application/json' => ['success' => true, 'message' => 'Announcements retrieved.', 'data' => [
        [
            'id' => 1,
            'title' => 'title',
            'icon' => 'icon-megaphone',
            'color' => 'info',
            'description' => 'description',
            'dismissible' => false,
            'disabled' => false,
            'created_at' => '2000-01-01T00:00:00.000000Z',
            'updated_at' => '2000-01-01T00:00:00.000000Z',
        ],
    ]]])]
    #[Response(401, 'Unauthenticated.', examples: ['application/json' => ['success' => false, 'message' => 'Unauthenticated.', 'data' => []]])]
    public function getAnnouncements(Request $request)
    {
        if ($request->user()->cannot('admin.announcements')) {
            return apiResponse('Unauthenticated.', apiError('admin.announcements.unauthenticated'), false, 401);
        }

        return apiResponse('Announcements retrieved.', QueryBuilder::for(Announcement::class)
            ->allowedSorts('id', 'title', 'icon', 'color', 'dismissible', 'disabled', 'created_at', 'updated_at')
            ->allowedFilters('title', 'icon', 'color', 'dismissible', 'disabled')
            ->paginate($request->query('perPage') === null ? null : (int) $request->query('perPage')));
    }

    #[Endpoint(title: 'Get Announcement')]
    #[Response(200, 'Announcement retrieved.', examples: ['application/json' => ['success' => true, 'message' => 'Announcement retrieved.', 'data' => [
        'id' => 1,
        'title' => 'title',
        'icon' => 'icon-megaphone',
        'color' => 'info',
        'description' => 'description',
        'dismissible' => false,
        'disabled' => false,
        'files' => [
            [
                'id' => 1,
                'name' => 'file.txt',
                'size' => 123,
                'mime_type' => 'text/plain',
                'download_url' => 'https://example.com/api/v1/admin/announcements/1/files/1/download',
            ],
        ],
        'access' => [
            'roles' => [
                ['id' => 1, 'name' => 'role name'],
            ],
            'permissions' => [
                ['id' => 1, 'name' => 'permission name'],
            ],
            'users' => [
                ['id' => 1, 'display_name' => 'display name'],
            ],
        ],
        'created_at' => '2000-01-01T00:00:00.000000Z',
        'updated_at' => '2000-01-01T00:00:00.000000Z',
    ]]])]
    #[Response(404, 'Announcement not found.', examples: ['application/json' => ['success' => false, 'message' => 'Announcement not found.', 'data' => []]])]
    #[Response(401, 'Unauthenticated.', examples: ['application/json' => ['success' => false, 'message' => 'Unauthenticated.', 'data' => []]])]
    public function getAnnouncement(Request $request, int $announcementId)
    {
        if ($request->user()->cannot('admin.announcements')) {
            return apiResponse('Unauthenticated.', apiError('admin.announcements.unauthenticated'), false, 401);
        }

        $announcement = Announcement::find($announcementId);
        if (! $announcement) {
            return apiResponse('Announcement not found.', apiError('admin.announcements.not_found'), false, 404);
        }

        return apiResponse('Announcement retrieved.', $this->announcementData($announcement));
    }

    #[Endpoint(title: 'Create Announcement')]
    #[Response(200, 'Announcement created.', examples: ['application/json' => ['success' => true, 'message' => 'Announcement created.', 'data' => [
        'id' => 1,
        'title' => 'title',
        'icon' => 'icon-megaphone',
        'color' => 'info',
        'description' => 'description',
        'dismissible' => false,
        'disabled' => false,
        'files' => [],
        'access' => [
            'roles' => [],
            'permissions' => [],
            'users' => [],
        ],
        'created_at' => '2000-01-01T00:00:00.000000Z',
        'updated_at' => '2000-01-01T00:00:00.000000Z',
    ]]])]
    #[Response(401, 'Unauthenticated.', examples: ['application/json' => ['success' => false, 'message' => 'Unauthenticated.', 'data' => []]])]
    public function createAnnouncement(Request $request)
    {
        if ($request->user()->cannot('admin.announcements.create')) {
            return apiResponse('Unauthenticated.', apiError('admin.announcements.unauthenticated'), false, 401);
        }

        $request->validate($this->validationRules());

        $announcement = Announcement::create([
            'title' => $request->input('title'),
            'icon' => $this->normalizeIcon($request->input('icon')),
            'color' => $request->input('color'),
            'description' => $request->input('description'),
            'dismissible' => (bool) $request->input('dismissible', false),
            'disabled' => (bool) $request->input('disabled', false),
        ]);

        $this->storeFiles($announcement, $request);
        $this->syncAccess($announcement, $request);

        return apiResponse('Announcement created.', $this->announcementData($announcement));
    }

    #[Endpoint(title: 'Update Announcement')]
    #[Response(200, 'Announcement updated.', examples: ['application/json' => ['success' => true, 'message' => 'Announcement updated.', 'data' => [
        'id' => 1,
        'title' => 'title',
        'icon' => 'icon-megaphone',
        'color' => 'info',
        'description' => 'description',
        'dismissible' => false,
        'disabled' => false,
        'files' => [],
        'access' => [
            'roles' => [],
            'permissions' => [],
            'users' => [],
        ],
        'created_at' => '2000-01-01T00:00:00.000000Z',
        'updated_at' => '2000-01-01T00:00:00.000000Z',
    ]]])]
    #[Response(404, 'Announcement not found.', examples: ['application/json' => ['success' => false, 'message' => 'Announcement not found.', 'data' => []]])]
    #[Response(401, 'Unauthenticated.', examples: ['application/json' => ['success' => false, 'message' => 'Unauthenticated.', 'data' => []]])]
    public function updateAnnouncement(Request $request, int $announcementId)
    {
        if ($request->user()->cannot('admin.announcements.update')) {
            return apiResponse('Unauthenticated.', apiError('admin.announcements.unauthenticated'), false, 401);
        }

        $announcement = Announcement::find($announcementId);
        if (! $announcement) {
            return apiResponse('Announcement not found.', apiError('admin.announcements.not_found'), false, 404);
        }

        $request->validate($this->validationRules());

        $announcement->update([
            'title' => $request->input('title'),
            'icon' => $this->normalizeIcon($request->input('icon')),
            'color' => $request->input('color'),
            'description' => $request->input('description'),
            'dismissible' => (bool) $request->input('dismissible', false),
            'disabled' => (bool) $request->input('disabled', false),
        ]);

        $this->storeFiles($announcement, $request);
        $this->syncAccess($announcement, $request);

        return apiResponse('Announcement updated.', $this->announcementData($announcement));
    }

    #[Endpoint(title: 'Delete Announcement')]
    #[Response(200, 'Announcement deleted.', examples: ['application/json' => ['success' => true, 'message' => 'Announcement deleted.', 'data' => []]])]
    #[Response(404, 'Announcement not found.', examples: ['application/json' => ['success' => false, 'message' => 'Announcement not found.', 'data' => []]])]
    #[Response(401, 'Unauthenticated.', examples: ['application/json' => ['success' => false, 'message' => 'Unauthenticated.', 'data' => []]])]
    public function deleteAnnouncement(Request $request, int $announcementId)
    {
        if ($request->user()->cannot('admin.announcements.delete')) {
            return apiResponse('Unauthenticated.', apiError('admin.announcements.unauthenticated'), false, 401);
        }

        $announcement = Announcement::find($announcementId);
        if (! $announcement) {
            return apiResponse('Announcement not found.', apiError('admin.announcements.not_found'), false, 404);
        }

        $announcement->media->each(fn ($media) => $media->delete());

        $announcement->delete();

        return apiResponse('Announcement deleted.');
    }

    #[Endpoint(title: 'Add Announcement Files')]
    #[Response(200, 'Files added.', examples: ['application/json' => ['success' => true, 'message' => 'Files added.', 'data' => [
        'id' => 1,
        'title' => 'title',
        'icon' => 'icon-megaphone',
        'color' => 'info',
        'description' => 'description',
        'dismissible' => false,
        'disabled' => false,
        'files' => [],
        'access' => [
            'roles' => [],
            'permissions' => [],
            'users' => [],
        ],
        'created_at' => '2000-01-01T00:00:00.000000Z',
        'updated_at' => '2000-01-01T00:00:00.000000Z',
    ]]])]
    #[Response(404, 'Announcement not found.', examples: ['application/json' => ['success' => false, 'message' => 'Announcement not found.', 'data' => []]])]
    #[Response(401, 'Unauthenticated.', examples: ['application/json' => ['success' => false, 'message' => 'Unauthenticated.', 'data' => []]])]
    public function addFiles(Request $request, int $announcementId)
    {
        if ($request->user()->cannot('admin.announcements.update')) {
            return apiResponse('Unauthenticated.', apiError('admin.announcements.unauthenticated'), false, 401);
        }

        $announcement = Announcement::find($announcementId);
        if (! $announcement) {
            return apiResponse('Announcement not found.', apiError('admin.announcements.not_found'), false, 404);
        }

        $request->validate([
            'files' => 'required|array',
            'files.*' => 'file|max:12000', // 12MB
        ]);

        $this->storeFiles($announcement, $request);

        return apiResponse('Files added.', $this->announcementData($announcement));
    }

    #[Endpoint(title: 'Delete Announcement File')]
    #[Response(200, 'File deleted.', examples: ['application/json' => ['success' => true, 'message' => 'File deleted.', 'data' => []]])]
    #[Response(404, 'File not found.', examples: ['application/json' => ['success' => false, 'message' => 'File not found.', 'data' => []]])]
    #[Response(401, 'Unauthenticated.', examples: ['application/json' => ['success' => false, 'message' => 'Unauthenticated.', 'data' => []]])]
    public function deleteFile(Request $request, int $announcementId, int $mediaId)
    {
        if ($request->user()->cannot('admin.announcements.update')) {
            return apiResponse('Unauthenticated.', apiError('admin.announcements.unauthenticated'), false, 401);
        }

        $announcement = Announcement::find($announcementId);
        if (! $announcement) {
            return apiResponse('Announcement not found.', apiError('admin.announcements.not_found'), false, 404);
        }

        $media = $announcement->media()
            ->where('collection_name', 'files')
            ->where('id', $mediaId)
            ->first();

        if (! $media) {
            return apiResponse('File not found.', apiError('admin.announcements.file_not_found'), false, 404);
        }

        $media->delete();

        return apiResponse('File deleted.');
    }

    #[Endpoint(title: 'Download Announcement File')]
    #[Response(200, 'File downloaded.')]
    #[Response(404, 'File not found.', examples: ['application/json' => ['success' => false, 'message' => 'File not found.', 'data' => []]])]
    #[Response(401, 'Unauthenticated.', examples: ['application/json' => ['success' => false, 'message' => 'Unauthenticated.', 'data' => []]])]
    public function downloadFile(Request $request, int $announcementId, int $mediaId)
    {
        if ($request->user()->cannot('admin.announcements')) {
            return apiResponse('Unauthenticated.', apiError('admin.announcements.unauthenticated'), false, 401);
        }

        $announcement = Announcement::find($announcementId);
        if (! $announcement) {
            return apiResponse('Announcement not found.', apiError('admin.announcements.not_found'), false, 404);
        }

        $media = $announcement->media()
            ->where('collection_name', 'files')
            ->where('id', $mediaId)
            ->first();

        if (! $media) {
            return apiResponse('File not found.', apiError('admin.announcements.file_not_found'), false, 404);
        }

        return response()->download($media->getPath(), $media->file_name);
    }

    private function validationRules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'icon' => 'required|string|max:255',
            'color' => 'required|in:primary,secondary,success,danger,warning,info',
            'description' => 'nullable|string',
            'dismissible' => 'nullable|boolean',
            'disabled' => 'nullable|boolean',
            'files' => 'nullable|array',
            'files.*' => 'file|max:12000', // 12MB
            'roles' => 'nullable|array',
            'roles.*' => 'integer|exists:roles,id',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
            'users' => 'nullable|array',
            'users.*' => 'integer|exists:users,id',
        ];
    }

    private function announcementData(Announcement $announcement): array
    {
        $announcement->load(['access.role', 'access.permission', 'access.user']);

        return array_merge($announcement->withoutRelations()->toArray(), [
            'files' => $announcement->getMedia('files')->map(fn ($media) => [
                'id' => $media->id,
                'name' => $media->file_name,
                'size' => $media->size,
                'mime_type' => $media->mime_type,
                'download_url' => route('api.admin.announcements.files.download', ['announcementId' => $announcement->id, 'mediaId' => $media->id]),
            ])->all(),
            'access' => [
                'roles' => $announcement->access->whereNotNull('role_id')->map(fn ($access) => $access->role)->filter()->map(fn ($role) => ['id' => $role->id, 'name' => $role->name])->values()->all(),
                'permissions' => $announcement->access->whereNotNull('permission_id')->map(fn ($access) => $access->permission)->filter()->map(fn ($permission) => ['id' => $permission->id, 'name' => $permission->name])->values()->all(),
                'users' => $announcement->access->whereNotNull('user_id')->map(fn ($access) => $access->user)->filter()->map(fn ($user) => ['id' => $user->id, 'display_name' => $user->getDisplayName()])->values()->all(),
            ],
        ]);
    }

    private function storeFiles(Announcement $announcement, Request $request): void
    {
        foreach ($request->file('files', []) as $file) {
            $announcement->addMedia($file)->toMediaCollection('files');
        }
    }

    private function syncAccess(Announcement $announcement, Request $request): void
    {
        $announcement->access()->delete();

        foreach ($request->input('roles', []) as $roleId) {
            $announcement->access()->create([
                'role_id' => $roleId,
                'announcement_id' => $announcement->id,
            ]);
        }

        foreach ($request->input('permissions', []) as $permissionId) {
            $announcement->access()->create([
                'permission_id' => $permissionId,
                'announcement_id' => $announcement->id,
            ]);
        }

        foreach ($request->input('users', []) as $userId) {
            $announcement->access()->create([
                'user_id' => $userId,
                'announcement_id' => $announcement->id,
            ]);
        }
    }

    private function normalizeIcon(?string $icon): ?string
    {
        if (! $icon) {
            return null;
        }

        if (str_starts_with($icon, 'bi') || str_starts_with($icon, 'icon-')) {
            return $icon;
        }

        return 'icon-'.$icon;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Tether\Core\Enums\OperationType;
use Tether\Core\Mutation\Mutation;
use Tether\Core\Sync\Snapshot;
use Tether\Server\Traits\Syncable;

/**
 * @property string $id
 * @property int|null $user_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string $payload
 * @property int $last_activity
 *
 * @method static Builder<static>|Session newModelQuery()
 * @method static Builder<static>|Session newQuery()
 * @method static Builder<static>|Session query()
 * @method static Builder<static>|Session whereId($value)
 * @method static Builder<static>|Session whereIpAddress($value)
 * @method static Builder<static>|Session whereLastActivity($value)
 * @method static Builder<static>|Session wherePayload($value)
 * @method static Builder<static>|Session whereUserAgent($value)
 * @method static Builder<static>|Session whereUserId($value)
 *
 * @property-read User|null $user
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 *
 * @mixin Eloquent
 * @mixin IdeHelperSession
 */
class Session extends Model
{
    use LogsActivity, Syncable;

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'user_id',
        'ip_address',
        'user_agent',
        'payload',
        'last_activity',
    ];

    protected $hidden = ['payload'];

    public static function tetherScope(Builder $query, string $clientId, Request $request): Builder
    {
        return $query->where('user_id', $request->user()->id);
    }

    public static function tetherPushAuthorize(Mutation $mutation, ?Model $record, Request $request): bool
    {
        return $mutation->getOperation() === OperationType::Delete
            && $record instanceof self
            && $record->user_id === $request->user()?->getKey();
    }

    public static function tetherPullSnapshotMapper(Snapshot $snapshot, Model $row): Snapshot
    {
        return $snapshot->withPayload(Arr::except($snapshot->payload, ['payload']));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(userModel());
    }

    public function getDisplayName(): string
    {
        return $this->ip_address ?? '';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept($this->hidden)
            ->dontLogIfAttributesChangedOnly(['updated_at'])
            ->setDescriptionForEvent(function ($eventName) {
                return 'user.session.'.$eventName;
            });
    }
}

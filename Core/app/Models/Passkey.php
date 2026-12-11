<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\LaravelPasskeys\Database\Factories\PasskeyFactory;
use Spatie\LaravelPasskeys\Models\Passkey as BasePasskey;
use Tether\Core\Mutation\Mutation;
use Tether\Core\Sync\Snapshot;
use Tether\Server\Traits\Syncable;
use Webauthn\PublicKeyCredentialSource;

/**
 * @property int $id
 * @property int $authenticatable_id
 * @property string $name
 * @property string $credential_id
 * @property PublicKeyCredentialSource $data
 * @property Carbon|null $last_used_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 * @property-read User $authenticatable
 *
 * @method static PasskeyFactory factory($count = null, $state = [])
 * @method static Builder<static>|Passkey newModelQuery()
 * @method static Builder<static>|Passkey newQuery()
 * @method static Builder<static>|Passkey query()
 * @method static Builder<static>|Passkey whereAuthenticatableId($value)
 * @method static Builder<static>|Passkey whereCreatedAt($value)
 * @method static Builder<static>|Passkey whereCredentialId($value)
 * @method static Builder<static>|Passkey whereData($value)
 * @method static Builder<static>|Passkey whereId($value)
 * @method static Builder<static>|Passkey whereLastUsedAt($value)
 * @method static Builder<static>|Passkey whereName($value)
 * @method static Builder<static>|Passkey whereUpdatedAt($value)
 *
 * @mixin Eloquent
 * @mixin IdeHelperPasskey
 */
class Passkey extends BasePasskey
{
    use LogsActivity, Syncable;

    public static function tetherScope(Builder $query, string $clientId, Request $request): Builder
    {
        $user = $request->user();

        return $query
            ->where('authenticatable_id', $user->getKey());
    }

    public static function tetherPushAuthorize(Mutation $mutation, ?Model $record, Request $request): bool
    {
        $user = $request->user();

        return $record instanceof self
            && $user !== null
            && $record->authenticatable_id === $user->getKey();
    }

    public static function tetherPullSnapshotMapper(Snapshot $snapshot, Model $row): Snapshot
    {
        return $snapshot->withPayload(Arr::except($snapshot->payload, ['data']));
    }

    public function getDisplayName(): string
    {
        return $this->name;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept($this->hidden)
            ->dontLogIfAttributesChangedOnly(['updated_at'])
            ->setDescriptionForEvent(function ($eventName) {
                return 'user.passkeys.' . $eventName;
            });
    }
}

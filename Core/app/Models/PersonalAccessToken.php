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
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;
use Laravel\Sanctum\TransientToken;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Tether\Core\Enums\OperationType;
use Tether\Core\Mutation\Mutation;
use Tether\Core\Sync\Snapshot;
use Tether\Server\Traits\Syncable;

/**
 * @property int $id
 * @property string $tokenable_type
 * @property int $tokenable_id
 * @property string $name
 * @property string $token
 * @property array<array-key, mixed>|null $abilities
 * @property Carbon|null $last_used_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 * @property-read Model|Eloquent $tokenable
 *
 * @method static Builder<static>|PersonalAccessToken newModelQuery()
 * @method static Builder<static>|PersonalAccessToken newQuery()
 * @method static Builder<static>|PersonalAccessToken query()
 * @method static Builder<static>|PersonalAccessToken whereAbilities($value)
 * @method static Builder<static>|PersonalAccessToken whereCreatedAt($value)
 * @method static Builder<static>|PersonalAccessToken whereExpiresAt($value)
 * @method static Builder<static>|PersonalAccessToken whereId($value)
 * @method static Builder<static>|PersonalAccessToken whereLastUsedAt($value)
 * @method static Builder<static>|PersonalAccessToken whereName($value)
 * @method static Builder<static>|PersonalAccessToken whereToken($value)
 * @method static Builder<static>|PersonalAccessToken whereTokenableId($value)
 * @method static Builder<static>|PersonalAccessToken whereTokenableType($value)
 * @method static Builder<static>|PersonalAccessToken whereUpdatedAt($value)
 *
 * @mixin Eloquent
 * @mixin IdeHelperPersonalAccessToken
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    use LogsActivity, Syncable;

    public static function tetherScope(Builder $query, string $clientId, Request $request): Builder
    {
        $user = $request->user();

        return $query
            ->where('tokenable_id', $user->getKey())
            ->where('tokenable_type', $user->getMorphClass());
    }

    public static function tetherPushAuthorize(Mutation $mutation, ?Model $record, Request $request): bool
    {
        $user = $request->user();

        if ($user === null) {
            return false;
        }

        if ($mutation->getOperation() !== OperationType::Create
            && ! ($record instanceof self
                && $record->tokenable_id === $user->getKey()
                && $record->tokenable_type === $user->getMorphClass())) {
            return false;
        }

        $payload = $mutation->getPayload();

        if (array_key_exists('abilities', $payload)
            && ! static::canAbilitiesBeGranted(
                is_array($payload['abilities']) ? $payload['abilities'] : [],
                $user->currentAccessToken(),
            )) {
            return false;
        }

        return true;
    }

    /**
     * A token may never hold more abilities than the token that requests it,
     * otherwise API keys could escalate their own privileges.
     */
    public static function canAbilitiesBeGranted(array $abilities, self|TransientToken|SanctumPersonalAccessToken|null $currentToken): bool
    {
        if (! $currentToken instanceof self) {
            return true;
        }

        $currentAbilities = $currentToken->abilities ?? [];

        if (in_array('*', $currentAbilities, true)) {
            return true;
        }

        return ! in_array('*', $abilities, true)
            && ! array_diff($abilities, $currentAbilities);
    }

    public static function tetherPushMutationMapper(Mutation $mutation, Request $request): Mutation
    {
        if ($mutation->getOperation() !== OperationType::Create) {
            return $mutation;
        }

        $user = $request->user();

        if ($user === null) {
            return $mutation;
        }

        // tokenable_* is not fillable on Sanctum tokens, so the server assigns ownership.
        return $mutation->withPayload([
            ...$mutation->getPayload(),
            'tokenable_id' => $user->getKey(),
            'tokenable_type' => $user->getMorphClass(),
        ]);
    }

    public static function tetherPullSnapshotMapper(Snapshot $snapshot, Model $row): Snapshot
    {
        return $snapshot->withPayload(Arr::except($snapshot->payload, ['token']));
    }

    public function getDisplayName(): string
    {
        $properties = json_decode($this->name);

        return data_get($properties, 'name') ?? '';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept($this->hidden)
            ->dontLogIfAttributesChangedOnly(['last_used_at', 'updated_at'])
            ->setDescriptionForEvent(function ($eventName) {
                return 'user.api_key.'.$eventName;
            });
    }

    protected function casts(): array
    {
        return [
            'name' => 'json',
        ];
    }
}

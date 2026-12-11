<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Modules\Core\Enums\SettingsProperty;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Tether\Core\Mutation\Mutation;
use Tether\Server\Traits\Syncable;

/**
 * @property int $id
 * @property int $user_id
 * @property string $key
 * @property string|null $value
 * @property string|null $properties
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 *
 * @method static Builder<static>|UserSetting newModelQuery()
 * @method static Builder<static>|UserSetting newQuery()
 * @method static Builder<static>|UserSetting query()
 * @method static Builder<static>|UserSetting whereCreatedAt($value)
 * @method static Builder<static>|UserSetting whereId($value)
 * @method static Builder<static>|UserSetting whereKey($value)
 * @method static Builder<static>|UserSetting whereProperties($value)
 * @method static Builder<static>|UserSetting whereUpdatedAt($value)
 * @method static Builder<static>|UserSetting whereUserId($value)
 * @method static Builder<static>|UserSetting whereValue($value)
 *
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 *
 * @mixin Eloquent
 * @mixin IdeHelperUserSetting
 */
class UserSetting extends Model
{
    use LogsActivity, Syncable;

    protected $fillable = [
        'user_id',
        'key',
        'value',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(userModel());
    }

    public static function tetherScope(Builder $query, string $clientId, Request $request): Builder
    {
        $query = $query->where('user_id', $request->user()->id);

        foreach ([SettingsProperty::HIDDEN, SettingsProperty::INTERNAL] as $property) {
            $query->whereRaw('json_extract(properties, ?) is not true', ['$.' . $property]);
        }

        return $query;
    }

    public static function tetherPushAuthorize(Mutation $mutation, ?Model $record, Request $request): bool
    {
        if (!$record instanceof self || $record->user_id !== $request->user()?->getKey()) {
            return false;
        }

        return $record->getProperty(SettingsProperty::HIDDEN) !== true
            && $record->getProperty(SettingsProperty::INTERNAL) !== true;
    }

    public function hasProperty(string $property): bool
    {
        $properties = $this->properties;

        if (is_string($properties)) {
            $properties = json_decode($properties, true) ?? [];
        }

        return isset($properties[$property]);
    }

    public function getProperty(string $property): mixed
    {
        $properties = $this->properties;

        if (is_string($properties)) {
            $properties = json_decode($properties, true) ?? [];
        }

        return $properties[$property] ?? null;
    }

    protected static function boot()
    {
        parent::boot();

        static::retrieved(function ($model) {
            Cache::remember("user_settings_$model->id", now()->addDay(), function () use ($model) {
                return $model;
            });
        });

        static::created(function ($model) {
            Cache::remember("user_settings_$model->id", now()->addDay(), function () use ($model) {
                return $model;
            });

            return true;
        });

        static::updated(function ($model) {
            Cache::forget("user_settings_$model->id");

            return true;
        });

        static::deleted(function ($model) {
            Cache::forget("user_settings_$model->id");

            return true;
        });
    }

    public function getDisplayName(): string
    {
        return $this->key;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept($this->hidden)
            ->dontLogIfAttributesChangedOnly(['updated_at'])
            ->setDescriptionForEvent(function ($eventName) {
                return 'user.settings.'.$eventName;
            });
    }
}

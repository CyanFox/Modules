<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Eloquent;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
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
 * @property string $key
 * @property string|null $value
 * @property string|null $properties
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static>|Setting newModelQuery()
 * @method static Builder<static>|Setting newQuery()
 * @method static Builder<static>|Setting query()
 * @method static Builder<static>|Setting whereCreatedAt($value)
 * @method static Builder<static>|Setting whereId($value)
 * @method static Builder<static>|Setting whereKey($value)
 * @method static Builder<static>|Setting whereProperties($value)
 * @method static Builder<static>|Setting whereUpdatedAt($value)
 * @method static Builder<static>|Setting whereValue($value)
 *
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 *
 * @mixin Eloquent
 * @mixin IdeHelperSetting
 */
class Setting extends Model
{
    use LogsActivity, Syncable;

    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
    ];

    public static function tetherScope(Builder $query, string $clientId, Request $request): Builder
    {
        $visibleIds = static::query()
            ->get()
            ->filter(fn (self $setting) => $setting->isVisibleTo($request->user()))
            ->pluck('id');

        return $query->whereIn('id', $visibleIds);
    }

    public static function tetherPushAuthorize(Mutation $mutation, ?Model $record, Request $request): bool
    {
        return false;
    }

    public function isVisibleTo(?Authenticatable $user): bool
    {
        if ($this->getProperty(SettingsProperty::INTERNAL)) {
            return false;
        }

        if (array_any($this->getProperty(SettingsProperty::PERMISSIONS) ?? [], fn ($permission) => ! $user?->can($permission))) {
            return false;
        }

        return array_all($this->getProperty(SettingsProperty::ROLES) ?? [], fn ($role) => $user?->hasRole($role));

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
            Cache::remember("settings_$model->id", now()->addDay(), function () use ($model) {
                return $model;
            });
        });

        static::created(function ($model) {
            Cache::remember("settings_$model->id", now()->addDay(), function () use ($model) {
                return $model;
            });

            return true;
        });

        static::updated(function ($model) {
            Cache::forget("settings_$model->id");

            return true;
        });

        static::deleted(function ($model) {
            Cache::forget("settings_$model->id");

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
                return 'settings.'.$eventName;
            });
    }
}

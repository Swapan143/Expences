<?php

namespace App\Models\Concerns;

use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(function (Model $model): void {
            ActivityLogger::fromCreated($model);
        });

        static::updated(function (Model $model): void {
            ActivityLogger::fromUpdated($model);
        });

        static::deleted(function (Model $model): void {
            ActivityLogger::fromDeleted($model);
        });
    }
}

<?php

namespace App\Support;

use App\Enums\ActivityAction;
use App\Enums\ExpenseStatus;
use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\User;
use BackedEnum;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ActivityLogger
{
    private static bool $enabled = true;

    /**
     * Run a callback without writing activity rows.
     */
    public static function withoutLogging(Closure $callback): mixed
    {
        $previous = static::$enabled;
        static::$enabled = false;

        try {
            return $callback();
        } finally {
            static::$enabled = $previous;
        }
    }

    /**
     * Record an activity row for the signed-in user, or an explicit actor.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function log(
        ActivityAction $action,
        ?Model $subject = null,
        ?string $description = null,
        array $properties = [],
        ?User $actor = null,
        ?string $subjectType = null,
    ): void {
        if (! static::$enabled) {
            return;
        }

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        $actor ??= auth()->user();

        ActivityLog::query()->create([
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subjectType ?? $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description ?? static::description($action, $actor, $subject),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => request()?->ip(),
            'user_agent' => Str::limit((string) request()?->userAgent(), 255, ''),
            'created_at' => now(),
        ]);
    }

    public static function fromCreated(Model $model): void
    {
        static::log(
            ActivityAction::Created,
            $model,
            properties: ['new' => static::values($model, array_keys($model->getAttributes()))],
        );
    }

    public static function fromUpdated(Model $model): void
    {
        $changes = array_values(array_filter(
            array_keys($model->getChanges()),
            fn (string $attribute): bool => ! in_array($attribute, ['updated_at', 'remember_token', 'reminder_sent_at'], true),
        ));

        if ($changes === []) {
            return;
        }

        static::log(
            static::updateAction($model),
            $model,
            properties: [
                'old' => static::values($model, $changes, original: true),
                'new' => static::values($model, $changes),
            ],
        );
    }

    public static function fromDeleted(Model $model): void
    {
        static::log(
            ActivityAction::Deleted,
            $model,
            properties: ['old' => static::values($model, array_keys($model->getAttributes()))],
        );
    }

    public static function description(ActivityAction $action, ?User $actor, ?Model $subject): string
    {
        $name = $actor?->name ?? 'Someone';
        $label = static::subjectLabel($subject);

        return match ($action) {
            ActivityAction::Created => $name.' created '.$label,
            ActivityAction::Updated => $name.' updated '.$label,
            ActivityAction::Deleted => $name.' deleted '.$label,
            ActivityAction::Approved => $name.' approved '.$label,
            ActivityAction::Rejected => $name.' rejected '.$label,
            ActivityAction::LoggedIn => $name.' signed in',
            ActivityAction::LoggedOut => $name.' signed out',
            ActivityAction::PasswordReset => $name.' reset their password',
            ActivityAction::SettingsUpdated => $name.' updated application settings',
        };
    }

    /**
     * @param  list<string>  $attributes
     * @return array<string, mixed>
     */
    public static function values(Model $model, array $attributes, bool $original = false): array
    {
        $values = [];

        foreach ($attributes as $attribute) {
            if (in_array($attribute, ['remember_token', 'updated_at', 'created_at'], true)) {
                continue;
            }

            if ($attribute === 'password') {
                $raw = $original ? $model->getOriginal('password') : $model->getAttribute('password');

                if ($raw !== null) {
                    $values['password'] = 'changed';
                }

                continue;
            }

            $raw = $original ? $model->getOriginal($attribute) : $model->getAttribute($attribute);

            if ($attribute === 'receipt_path') {
                $values['receipt'] = filled($raw);

                continue;
            }

            $values[$attribute] = static::scalar($raw);
        }

        return $values;
    }

    private static function updateAction(Model $model): ActivityAction
    {
        if ($model instanceof Expense && $model->wasChanged('status')) {
            return match ($model->status) {
                ExpenseStatus::Approved => ActivityAction::Approved,
                ExpenseStatus::Rejected => ActivityAction::Rejected,
                default => ActivityAction::Updated,
            };
        }

        return ActivityAction::Updated;
    }

    private static function subjectLabel(?Model $subject): string
    {
        if ($subject === null) {
            return 'a record';
        }

        $name = match (true) {
            isset($subject->title) => (string) $subject->title,
            isset($subject->name) => (string) $subject->name,
            isset($subject->body) => Str::limit(strip_tags((string) $subject->body), 40),
            default => '#'.$subject->getKey(),
        };

        $type = match ($subject->getMorphClass()) {
            'expense' => 'expense',
            'user' => 'account',
            'category' => 'category',
            'setting' => 'setting',
            'meeting' => 'meeting',
            'discussion' => 'discussion',
            'reply' => 'reply',
            default => Str::lower(class_basename($subject)),
        };

        return trim($type.' '.$name);
    }

    private static function scalar(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return $value;
    }
}

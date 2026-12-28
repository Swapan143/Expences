<?php

namespace App\Models;

use App\Enums\ActivityAction;
use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'user_id',
    'action',
    'subject_type',
    'subject_id',
    'description',
    'properties',
    'ip_address',
    'user_agent',
])]
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return list<string>
     */
    public static function subjectTypes(): array
    {
        return ['expense', 'user', 'category', 'setting', 'meeting', 'discussion', 'reply'];
    }

    public function subjectTypeLabel(): string
    {
        return match ($this->subject_type) {
            'expense' => 'Expense',
            'user' => 'User',
            'category' => 'Category',
            'setting' => 'Settings',
            'meeting' => 'Meeting',
            'discussion' => 'Discussion',
            'reply' => 'Reply',
            default => '—',
        };
    }

    /**
     * @return list<string>
     */
    public function propertyLines(): array
    {
        $lines = [];

        foreach ($this->properties ?? [] as $group => $fields) {
            if (! is_array($fields)) {
                $lines[] = $group.': '.$this->stringify($fields);

                continue;
            }

            foreach ($fields as $key => $value) {
                $prefix = in_array($group, ['old', 'new'], true) ? $group.' ' : '';
                $lines[] = $prefix.$key.': '.$this->stringify($value);
            }
        }

        return $lines;
    }

    private function stringify(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'yes' : 'no';
        }

        if ($value === null) {
            return 'empty';
        }

        if (is_array($value)) {
            return json_encode($value) ?: '';
        }

        return (string) $value;
    }
}

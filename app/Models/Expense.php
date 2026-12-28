<?php

namespace App\Models;

use App\Enums\ExpenseStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\LogsActivity;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

#[Fillable([
    'expense_date',
    'expense_category_id',
    'title',
    'amount',
    'payment_method',
    'description',
    'receipt_path',
    'status',
    'approved_by',
    'approved_at',
    'rejection_reason',
    'created_by',
    'updated_by',
])]
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var array<string, string>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'status' => ExpenseStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    /**
     * SQLite stores the date cast as a datetime string, so equality needs date().
     * MySQL date columns stay bare so the expense_date index can be used.
     */
    public static function dateColumn(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? 'date(expense_date)'
            : 'expense_date';
    }

    /**
     * @return array<string, mixed>
     */
    public static function openingApprovalFor(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return [
                'status' => ExpenseStatus::Approved,
                'approved_by' => $user->id,
                'approved_at' => now(),
                'rejection_reason' => null,
            ];
        }

        return [
            'status' => ExpenseStatus::Pending,
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPending(): bool
    {
        return $this->status === ExpenseStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === ExpenseStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->status === ExpenseStatus::Rejected;
    }

    public function markApproved(User $approver): void
    {
        $this->forceFill([
            'status' => ExpenseStatus::Approved,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejection_reason' => null,
            'updated_by' => $approver->id,
        ])->save();
    }

    public function markRejected(User $approver, ?string $reason): void
    {
        $this->forceFill([
            'status' => ExpenseStatus::Rejected,
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => $reason,
            'updated_by' => $approver->id,
        ])->save();
    }

    public function returnToPending(): void
    {
        $this->forceFill([
            'status' => ExpenseStatus::Pending,
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ])->save();
    }

    /**
     * Compare the date column. SQLite stores the cast with a time, so it needs date().
     */
    #[Scope]
    protected function dated(Builder $query, string $operator, string $date): void
    {
        if (! in_array($operator, ['=', '>=', '<='], true)) {
            throw new InvalidArgumentException('Unsupported expense date operator.');
        }

        $query->whereRaw(static::dateColumn().' '.$operator.' ?', [$date]);
    }

    #[Scope]
    protected function approved(Builder $query): Builder
    {
        return $query->where('status', ExpenseStatus::Approved);
    }

    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', ExpenseStatus::Pending);
    }
}

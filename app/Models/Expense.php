<?php

namespace App\Models;

use App\Enums\PaymentMethod;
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
    'created_by',
    'updated_by',
])]
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory, SoftDeletes;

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

    /**
     * Compare the date column. SQLite stores the cast with a time, so it needs date().
     */
    #[Scope]
    protected function dated(Builder $query, string $operator, string $date): void
    {
        if (! in_array($operator, ['=', '>=', '<='], true)) {
            throw new InvalidArgumentException('Unsupported expense date operator.');
        }

        $column = DB::connection()->getDriverName() === 'sqlite'
            ? 'date(expense_date)'
            : 'expense_date';

        $query->whereRaw($column.' '.$operator.' ?', [$date]);
    }
}

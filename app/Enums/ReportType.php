<?php

namespace App\Enums;

enum ReportType: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Yearly = 'yearly';
    case Category = 'category';
    case PaymentMethod = 'payment_method';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Daily',
            self::Weekly => 'Weekly',
            self::Monthly => 'Monthly',
            self::Yearly => 'Yearly',
            self::Category => 'Category',
            self::PaymentMethod => 'Payment method',
        };
    }

    public function groupHeading(): string
    {
        return match ($this) {
            self::Category => 'Category',
            self::PaymentMethod => 'Payment method',
            default => 'Period',
        };
    }

    public function superAdminOnly(): bool
    {
        return match ($this) {
            self::Yearly, self::Category, self::PaymentMethod => true,
            default => false,
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function defaultRange(): array
    {
        $today = now();

        return match ($this) {
            self::Daily => [$today->toDateString(), $today->toDateString()],
            self::Weekly => [
                $today->copy()->startOfWeek()->toDateString(),
                $today->copy()->endOfWeek()->toDateString(),
            ],
            self::Yearly => [
                $today->copy()->startOfYear()->toDateString(),
                $today->copy()->endOfYear()->toDateString(),
            ],
            default => [
                $today->copy()->startOfMonth()->toDateString(),
                $today->copy()->endOfMonth()->toDateString(),
            ],
        };
    }
}

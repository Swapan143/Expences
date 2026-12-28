<?php

namespace App\Enums;

enum ActivityAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case LoggedIn = 'logged_in';
    case LoggedOut = 'logged_out';
    case PasswordReset = 'password_reset';
    case SettingsUpdated = 'settings_updated';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Created',
            self::Updated => 'Updated',
            self::Deleted => 'Deleted',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::LoggedIn => 'Signed in',
            self::LoggedOut => 'Signed out',
            self::PasswordReset => 'Password reset',
            self::SettingsUpdated => 'Settings',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Created, self::Approved, self::LoggedIn => 'text-bg-success',
            self::Updated, self::PasswordReset, self::SettingsUpdated => 'text-bg-primary',
            self::Deleted, self::Rejected, self::LoggedOut => 'text-bg-warning',
        };
    }
}

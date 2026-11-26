<?php

namespace App\Enums;

enum ArtistApplicationStatus: string
{
    case PENDING = 'pending';
    case UNDER_REVIEW = 'under_review';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending Review',
            self::UNDER_REVIEW => 'Under Review',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Not Approved',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PENDING => 'bg-amber-50 text-amber-800 border-amber-200',
            self::UNDER_REVIEW => 'bg-sky-50 text-sky-800 border-sky-200',
            self::APPROVED => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::REJECTED => 'bg-rose-50 text-rose-800 border-rose-200',
        };
    }

    public function isActive(): bool
    {
        return $this === self::PENDING || $this === self::UNDER_REVIEW;
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::PENDING => in_array($next, [self::UNDER_REVIEW, self::APPROVED, self::REJECTED], true),
            self::UNDER_REVIEW => in_array($next, [self::APPROVED, self::REJECTED], true),
            self::APPROVED, self::REJECTED => false,
        };
    }
}

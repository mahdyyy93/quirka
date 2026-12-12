<?php

namespace App\Enums;

enum DesignStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::SUBMITTED => 'Awaiting Review',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-gray-50 text-gray-700 border-gray-200',
            self::SUBMITTED => 'bg-amber-50 text-amber-800 border-amber-200',
            self::APPROVED => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::REJECTED => 'bg-rose-50 text-rose-800 border-rose-200',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::DRAFT => [self::SUBMITTED],
            self::SUBMITTED => [self::APPROVED, self::REJECTED],
            self::REJECTED => [self::DRAFT, self::SUBMITTED],
            self::APPROVED => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }
}

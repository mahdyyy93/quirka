<?php

namespace App\Policies;

use App\Models\ArtistApplication;
use App\Models\User;

class ArtistApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('artist-applications.index');
    }

    public function view(User $user, ArtistApplication $application): bool
    {
        return $user->id === $application->user_id || $user->can('artist-applications.index');
    }

    public function create(User $user): bool
    {
        return $user->isCustomer() && ! $user->hasRole('admin') && $user->role !== 'admin';
    }

    public function markUnderReview(User $user, ArtistApplication $application): bool
    {
        return $user->can('artist-applications.under-review') && $user->id !== $application->user_id;
    }

    public function approve(User $user, ArtistApplication $application): bool
    {
        return $user->can('artist-applications.approve') && $user->id !== $application->user_id;
    }

    public function reject(User $user, ArtistApplication $application): bool
    {
        return $user->can('artist-applications.reject') && $user->id !== $application->user_id;
    }
}

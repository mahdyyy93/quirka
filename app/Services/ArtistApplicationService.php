<?php

namespace App\Services;

use App\Enums\ArtistApplicationStatus;
use App\Jobs\ProvisionArtistWalletJob;
use App\Models\ArtistApplication;
use App\Models\ArtistApplicationHistory;
use App\Models\Role;
use App\Models\User;
use App\Services\Artists\ArtistProfiles;
use App\Services\Artists\FoundingArtists;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ArtistApplicationService
{
    /**
     * Determine whether the given user can submit a new application and why/why not.
     *
     * @return array{
     *     can_apply: bool,
     *     reason: ?string,
     *     active_application: ?ArtistApplication,
     *     latest_application: ?ArtistApplication,
     * }
     */
    public function eligibilityFor(User $user): array
    {
        /** @var ArtistApplication|null $latest */
        $latest = ArtistApplication::where('user_id', $user->id)
            ->latest('submitted_at')
            ->latest('id')
            ->first();

        if ($user->isArtist()) {
            return [
                'can_apply' => false,
                'reason' => 'Your account already has approved Quirka Artist access.',
                'active_application' => null,
                'latest_application' => $latest,
            ];
        }

        if ($user->isAdmin() || ! $user->isCustomer()) {
            return [
                'can_apply' => false,
                'reason' => 'Only registered customer accounts can submit an artist application.',
                'active_application' => null,
                'latest_application' => $latest,
            ];
        }

        /** @var ArtistApplication|null $active */
        $active = ArtistApplication::where('user_id', $user->id)
            ->active()
            ->first();

        if ($active) {
            return [
                'can_apply' => false,
                'reason' => 'You already have an active artist application in progress.',
                'active_application' => $active,
                'latest_application' => $latest,
            ];
        }

        if ($latest && $latest->status === ArtistApplicationStatus::APPROVED) {
            return [
                'can_apply' => false,
                'reason' => 'Your artist application has already been approved.',
                'active_application' => null,
                'latest_application' => $latest,
            ];
        }

        if ($latest && $latest->status === ArtistApplicationStatus::REJECTED && ! $latest->canBeReapplied()) {
            $eligibleDate = $latest->reapply_eligible_at?->format('M j, Y');

            return [
                'can_apply' => false,
                'reason' => $eligibleDate
                    ? "You may submit a new application starting on {$eligibleDate}."
                    : 'Your account is currently in a reapplication waiting period.',
                'active_application' => null,
                'latest_application' => $latest,
            ];
        }

        return [
            'can_apply' => true,
            'reason' => null,
            'active_application' => null,
            'latest_application' => $latest,
        ];
    }

    /**
     * Submit a new artist application safely with duplicate and concurrency protection.
     *
     * @param  array<string, mixed>  $data
     */
    public function submit(User $user, array $data): ArtistApplication
    {
        try {
            return DB::transaction(function () use ($user, $data): ArtistApplication {
                $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
                $eligibility = $this->eligibilityFor($lockedUser);

                if (! $eligibility['can_apply']) {
                    throw new DomainException($eligibility['reason'] ?? 'You are not eligible to submit an artist application.');
                }

                $now = now();
                $styles = $this->normalizeStyles($data['artistic_styles'] ?? []);
                $links = $this->normalizePortfolioLinks($data['portfolio_links'] ?? []);

                if ($styles === []) {
                    throw new DomainException('Please select or enter at least one valid artistic style.');
                }

                if ($links === []) {
                    throw new DomainException('Please provide at least one valid external portfolio link.');
                }

                $soldOnline = (bool) ($data['sold_online_before'] ?? false);
                $previousChannels = $soldOnline
                    ? $this->cleanNullableString($data['previous_sales_channels'] ?? null)
                    : null;

                $application = ArtistApplication::create([
                    'user_id' => $lockedUser->id,
                    'active_user_id' => $lockedUser->id,
                    'status' => ArtistApplicationStatus::PENDING,
                    'artist_display_name' => trim((string) $data['artist_display_name']),
                    'short_bio' => trim((string) $data['short_bio']),
                    'artistic_styles' => $styles,
                    'portfolio_links' => $links,
                    'why_join_quirka' => trim((string) $data['why_join_quirka']),
                    'sold_online_before' => $soldOnline,
                    'previous_sales_channels' => $previousChannels,
                    'marketplace_expectations' => trim((string) $data['marketplace_expectations']),
                    'policy_version' => (string) config('artist_application.policy_version', '2026-11-v1'),
                    'policy_accepted_at' => $now,
                    'accuracy_confirmed_at' => $now,
                    'submitted_at' => $now,
                ]);

                ArtistApplicationHistory::create([
                    'artist_application_id' => $application->id,
                    'actor_id' => $lockedUser->id,
                    'from_status' => null,
                    'to_status' => ArtistApplicationStatus::PENDING,
                    'notes' => 'Application submitted with Policy '.(string) $application->policy_version.'.',
                    'created_at' => $now,
                ]);

                return $application;
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw new DomainException('You already have an active artist application in progress.');
            }

            throw $e;
        }
    }

    public function markUnderReview(ArtistApplication $application, User $reviewer, ?string $notes = null): ArtistApplication
    {
        return DB::transaction(function () use ($application, $reviewer, $notes): ArtistApplication {
            $locked = ArtistApplication::where('id', $application->id)->lockForUpdate()->firstOrFail();

            $this->guardReviewer($locked, $reviewer);
            $this->guardTransition($locked, ArtistApplicationStatus::UNDER_REVIEW);

            $from = $locked->status;
            $cleanNotes = $this->cleanNullableString($notes);

            $locked->update([
                'status' => ArtistApplicationStatus::UNDER_REVIEW,
                'reviewed_by' => $reviewer->id,
                'review_notes' => $cleanNotes ?? $locked->review_notes,
            ]);

            ArtistApplicationHistory::create([
                'artist_application_id' => $locked->id,
                'actor_id' => $reviewer->id,
                'from_status' => $from,
                'to_status' => ArtistApplicationStatus::UNDER_REVIEW,
                'notes' => $cleanNotes ?? 'Application moved to under review.',
                'created_at' => now(),
            ]);

            return $locked->fresh(['user', 'reviewer', 'histories.actor']) ?? $locked;
        });
    }

    public function approve(ArtistApplication $application, User $reviewer, ?string $notes = null): ArtistApplication
    {
        $approved = DB::transaction(function () use ($application, $reviewer, $notes): ArtistApplication {
            $locked = ArtistApplication::where('id', $application->id)->lockForUpdate()->firstOrFail();

            $this->guardReviewer($locked, $reviewer);
            $this->guardTransition($locked, ArtistApplicationStatus::APPROVED);

            $from = $locked->status;
            $now = now();
            $cleanNotes = $this->cleanNullableString($notes);

            $locked->update([
                'active_user_id' => null,
                'status' => ArtistApplicationStatus::APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => $now,
                'review_notes' => $cleanNotes ?? $locked->review_notes,
                'rejection_reason' => null,
                'reapply_eligible_at' => null,
            ]);

            $applicant = User::where('id', $locked->user_id)->lockForUpdate()->firstOrFail();
            $artistRole = Role::firstOrCreate(['name' => 'artist', 'guard_name' => 'web']);
            $applicant->assignSingleRole($artistRole);
            app(FoundingArtists::class)->claim($applicant);
            app(ArtistProfiles::class)->ensureFor($applicant);

            ArtistApplicationHistory::create([
                'artist_application_id' => $locked->id,
                'actor_id' => $reviewer->id,
                'from_status' => $from,
                'to_status' => ArtistApplicationStatus::APPROVED,
                'notes' => $cleanNotes ?? 'Application approved and artist role granted.',
                'created_at' => $now,
            ]);

            return $locked;
        });

        ProvisionArtistWalletJob::dispatch($approved->user_id)->afterCommit();

        return $approved->fresh(['user', 'reviewer', 'histories.actor']) ?? $approved;
    }

    public function reject(
        ArtistApplication $application,
        User $reviewer,
        string $rejectionReason,
        ?string $notes = null,
    ): ArtistApplication {
        $reason = trim($rejectionReason);

        if ($reason === '') {
            throw new DomainException('Please provide a clear reason when rejecting an application.');
        }

        return DB::transaction(function () use ($application, $reviewer, $reason, $notes): ArtistApplication {
            $locked = ArtistApplication::where('id', $application->id)->lockForUpdate()->firstOrFail();

            $this->guardReviewer($locked, $reviewer);
            $this->guardTransition($locked, ArtistApplicationStatus::REJECTED);

            $from = $locked->status;
            $now = now();
            $cooldownDays = max(0, (int) config('artist_application.reapplication_cooldown_days', 7));
            $eligibleAt = $cooldownDays > 0 ? $now->copy()->addDays($cooldownDays) : null;
            $cleanNotes = $this->cleanNullableString($notes);

            $locked->update([
                'active_user_id' => null,
                'status' => ArtistApplicationStatus::REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => $now,
                'rejection_reason' => $reason,
                'review_notes' => $cleanNotes ?? $locked->review_notes,
                'reapply_eligible_at' => $eligibleAt,
            ]);

            ArtistApplicationHistory::create([
                'artist_application_id' => $locked->id,
                'actor_id' => $reviewer->id,
                'from_status' => $from,
                'to_status' => ArtistApplicationStatus::REJECTED,
                'notes' => $reason,
                'created_at' => $now,
            ]);

            return $locked->fresh(['user', 'reviewer', 'histories.actor']) ?? $locked;
        });
    }

    protected function guardReviewer(ArtistApplication $application, User $reviewer): void
    {
        if ($application->user_id === $reviewer->id) {
            throw new DomainException('Reviewers cannot process their own artist application.');
        }
    }

    protected function guardTransition(ArtistApplication $application, ArtistApplicationStatus $target): void
    {
        if (! $application->status->canTransitionTo($target)) {
            throw new DomainException("Cannot transition application from {$application->status->label()} to {$target->label()}.");
        }
    }

    /**
     * @param  array<int, mixed>  $rawStyles
     * @return list<string>
     */
    public function normalizeStyles(array $rawStyles): array
    {
        $seen = [];
        $normalized = [];

        foreach ($rawStyles as $style) {
            if (! is_string($style)) {
                continue;
            }

            $clean = trim(preg_replace('/\s+/', ' ', $style) ?? '');

            if ($clean === '' || mb_strlen($clean) < 2) {
                continue;
            }

            $key = mb_strtolower($clean);

            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $normalized[] = mb_substr($clean, 0, 60);
            }
        }

        return $normalized;
    }

    /**
     * @param  array<int, mixed>  $rawLinks
     * @return list<array{platform: string, url: string}>
     */
    public function normalizePortfolioLinks(array $rawLinks): array
    {
        $seenUrls = [];
        $normalized = [];

        foreach ($rawLinks as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $platform = trim((string) ($entry['platform'] ?? ''));
            $url = trim((string) ($entry['url'] ?? ''));

            if ($platform === '' || $url === '') {
                continue;
            }

            $urlKey = mb_strtolower($url);

            if (isset($seenUrls[$urlKey])) {
                continue;
            }

            $seenUrls[$urlKey] = true;
            $normalized[] = [
                'platform' => mb_substr($platform, 0, 60),
                'url' => mb_substr($url, 0, 500),
            ];
        }

        return $normalized;
    }

    protected function cleanNullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    protected function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;

        return in_array($sqlState, ['23000', '23505'], true);
    }
}

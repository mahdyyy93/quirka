<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewArtistApplicationRequest;
use App\Models\ArtistApplication;
use App\Services\ArtistApplicationService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ArtistApplicationReviewController extends Controller
{
    public function __construct(private ArtistApplicationService $service) {}

    public function markUnderReview(
        ReviewArtistApplicationRequest $request,
        ArtistApplication $artistApplication,
    ): JsonResponse {
        /** @var \App\Models\User $reviewer */
        $reviewer = $request->user();

        Gate::authorize('markUnderReview', $artistApplication);

        try {
            $updated = $this->service->markUnderReview(
                $artistApplication,
                $reviewer,
                $request->validated('review_notes'),
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Application marked as under review.',
            'data' => $updated,
        ]);
    }

    public function approve(
        ReviewArtistApplicationRequest $request,
        ArtistApplication $artistApplication,
    ): JsonResponse {
        /** @var \App\Models\User $reviewer */
        $reviewer = $request->user();

        Gate::authorize('approve', $artistApplication);

        try {
            $updated = $this->service->approve(
                $artistApplication,
                $reviewer,
                $request->validated('review_notes'),
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Application approved and artist access granted.',
            'data' => $updated,
        ]);
    }

    public function reject(
        Request $request,
        ArtistApplication $artistApplication,
    ): JsonResponse {
        /** @var \App\Models\User $reviewer */
        $reviewer = $request->user();

        Gate::authorize('reject', $artistApplication);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:10', 'max:2000'],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $updated = $this->service->reject(
                $artistApplication,
                $reviewer,
                $validated['rejection_reason'],
                $validated['review_notes'] ?? null,
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Application marked as not approved.',
            'data' => $updated,
        ]);
    }
}

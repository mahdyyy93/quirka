<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreArtistApplicationRequest;
use App\Services\ArtistApplicationService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtistApplicationController extends Controller
{
    public function __construct(private ArtistApplicationService $service) {}

    public function status(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $eligibility = $this->service->eligibilityFor($user);

        return response()->json([
            'can_apply' => $eligibility['can_apply'],
            'reason' => $eligibility['reason'],
            'policy_version' => config('artist_application.policy_version'),
            'latest_application' => $eligibility['latest_application'],
        ]);
    }

    public function store(StoreArtistApplicationRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        try {
            $application = $this->service->submit($user, $request->validated());
        } catch (DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Your artist application has been submitted for review.',
            'data' => $application,
        ], 201);
    }
}

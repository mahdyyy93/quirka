<?php

namespace App\Livewire\Artist;

use App\Http\Requests\StoreArtistApplicationRequest;
use App\Models\ArtistApplication;
use App\Services\ArtistApplicationService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class BecomeArtist extends Component
{
    public string $artist_display_name = '';

    public string $short_bio = '';

    /** @var list<string> */
    public array $selected_styles = [];

    public string $custom_style_input = '';

    /** @var list<array{platform: string, custom_platform: string, url: string}> */
    public array $portfolio_links = [];

    public string $why_join_quirka = '';

    public ?string $sold_online_before = null;

    public string $previous_sales_channels = '';

    public string $marketplace_expectations = '';

    public bool $accept_policy = false;

    public bool $confirm_accuracy = false;

    public bool $showReapplyForm = false;

    public string $submissionError = '';

    public string $submissionSuccess = '';

    public function mount(ArtistApplicationService $service): void
    {
        $user = Auth::user();

        if (! $user) {
            return;
        }

        $this->resetFormFields();

        $eligibility = $service->eligibilityFor($user);

        if ($eligibility['latest_application'] === null && $eligibility['can_apply']) {
            $this->showReapplyForm = true;
        }
    }

    public function toggleStyle(string $style): void
    {
        $clean = trim($style);

        if ($clean === '') {
            return;
        }

        $existingIndex = null;
        foreach ($this->selected_styles as $index => $selected) {
            if (mb_strtolower($selected) === mb_strtolower($clean)) {
                $existingIndex = $index;
                break;
            }
        }

        if ($existingIndex !== null) {
            unset($this->selected_styles[$existingIndex]);
            $this->selected_styles = array_values($this->selected_styles);

            return;
        }

        if (count($this->selected_styles) >= 15) {
            $this->addError('artistic_styles', 'You can select up to 15 artistic styles.');

            return;
        }

        $this->selected_styles[] = $clean;
        $this->resetErrorBag('artistic_styles');
    }

    public function addCustomStyle(): void
    {
        $clean = trim(preg_replace('/\s+/', ' ', $this->custom_style_input) ?? '');

        if (mb_strlen($clean) < 2) {
            $this->addError('custom_style_input', 'Please enter at least 2 characters for a custom style.');

            return;
        }

        if (mb_strlen($clean) > 60) {
            $this->addError('custom_style_input', 'Custom style cannot exceed 60 characters.');

            return;
        }

        foreach ($this->selected_styles as $selected) {
            if (mb_strtolower($selected) === mb_strtolower($clean)) {
                $this->custom_style_input = '';
                $this->resetErrorBag('custom_style_input');

                return;
            }
        }

        if (count($this->selected_styles) >= 15) {
            $this->addError('artistic_styles', 'You can select up to 15 artistic styles.');

            return;
        }

        $this->selected_styles[] = $clean;
        $this->custom_style_input = '';
        $this->resetErrorBag(['custom_style_input', 'artistic_styles']);
    }

    public function removeStyle(int $index): void
    {
        if (isset($this->selected_styles[$index])) {
            unset($this->selected_styles[$index]);
            $this->selected_styles = array_values($this->selected_styles);
        }
    }

    public function addPortfolioLink(): void
    {
        if (count($this->portfolio_links) >= 10) {
            $this->addError('portfolio_links', 'You can provide up to 10 external links.');

            return;
        }

        $this->portfolio_links[] = [
            'platform' => 'Instagram',
            'custom_platform' => '',
            'url' => '',
        ];
    }

    public function removePortfolioLink(int $index): void
    {
        if (count($this->portfolio_links) <= 1) {
            return;
        }

        if (isset($this->portfolio_links[$index])) {
            unset($this->portfolio_links[$index]);
            $this->portfolio_links = array_values($this->portfolio_links);
        }
    }

    public function updatedSoldOnlineBefore(?string $value): void
    {
        if ($value !== '1') {
            $this->previous_sales_channels = '';
        }
    }

    public function startReapplication(): void
    {
        $this->submissionError = '';
        $this->submissionSuccess = '';
        $this->resetFormFields();
        $this->showReapplyForm = true;
    }

    #[Computed]
    public function isSubmittable(): bool
    {
        $bioMin = (int) config('artist_application.bio_min_length', 30);
        $bioMax = (int) config('artist_application.bio_max_length', 1000);
        $bioLength = mb_strlen(trim($this->short_bio));

        if (mb_strlen(trim($this->artist_display_name)) < 2) {
            return false;
        }

        if ($bioLength < $bioMin || $bioLength > $bioMax) {
            return false;
        }

        if (count($this->selected_styles) < 1) {
            return false;
        }

        $resolvedLinks = $this->resolvedPortfolioLinks();
        if (count($resolvedLinks) < 1) {
            return false;
        }

        foreach ($resolvedLinks as $link) {
            if (mb_strlen($link['platform']) < 2 || filter_var($link['url'], FILTER_VALIDATE_URL) === false) {
                return false;
            }

            $scheme = parse_url($link['url'], PHP_URL_SCHEME);
            if (! in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
                return false;
            }
        }

        if (mb_strlen(trim($this->why_join_quirka)) < 20) {
            return false;
        }

        if (! in_array($this->sold_online_before, ['0', '1'], true)) {
            return false;
        }

        if (mb_strlen(trim($this->marketplace_expectations)) < 20) {
            return false;
        }

        return $this->accept_policy && $this->confirm_accuracy;
    }

    public function submit(ArtistApplicationService $service): void
    {
        $this->submissionError = '';
        $this->submissionSuccess = '';

        $user = Auth::user();

        if (! $user) {
            abort(403);
        }

        $payload = [
            'artist_display_name' => $this->artist_display_name,
            'short_bio' => $this->short_bio,
            'artistic_styles' => $this->selected_styles,
            'portfolio_links' => $this->resolvedPortfolioLinks(),
            'why_join_quirka' => $this->why_join_quirka,
            'sold_online_before' => $this->sold_online_before === null ? null : $this->sold_online_before === '1',
            'previous_sales_channels' => $this->sold_online_before === '1' ? $this->previous_sales_channels : null,
            'marketplace_expectations' => $this->marketplace_expectations,
            'accept_policy' => $this->accept_policy,
            'confirm_accuracy' => $this->confirm_accuracy,
        ];

        $validated = validator(
            $payload,
            StoreArtistApplicationRequest::applicationRules(),
            StoreArtistApplicationRequest::applicationMessages(),
        )->validate();

        try {
            $service->submit($user, $validated);
        } catch (DomainException $e) {
            $this->submissionError = $e->getMessage();

            return;
        }

        $this->submissionSuccess = 'Your artist application has been received and is now pending review by the Quirka curatorial team.';
        $this->showReapplyForm = false;
        $this->resetFormFields();
    }

    public function render(ArtistApplicationService $service): View
    {
        $user = Auth::user();

        if (! $user) {
            abort(403);
        }

        $eligibility = $service->eligibilityFor($user);

        /** @var Collection<int, ArtistApplication> $history */
        $history = $user->artistApplications()->get();

        return view('livewire.artist.become-artist', [
            'eligibility' => $eligibility,
            'history' => $history,
            'suggestedStyles' => config('artist_application.artistic_styles', []),
            'suggestedPlatforms' => config('artist_application.social_platforms', []),
            'bioMax' => (int) config('artist_application.bio_max_length', 1000),
            'bioMin' => (int) config('artist_application.bio_min_length', 30),
            'policyVersion' => (string) config('artist_application.policy_version', '2026-11-v1'),
        ]);
    }

    /**
     * @return list<array{platform: string, url: string}>
     */
    protected function resolvedPortfolioLinks(): array
    {
        $resolved = [];

        foreach ($this->portfolio_links as $row) {
            $platform = trim((string) ($row['platform'] ?? ''));
            if ($platform === 'Other') {
                $custom = trim((string) ($row['custom_platform'] ?? ''));
                $platform = $custom !== '' ? $custom : 'Other';
            }

            $resolved[] = [
                'platform' => $platform,
                'url' => trim((string) ($row['url'] ?? '')),
            ];
        }

        return $resolved;
    }

    protected function resetFormFields(): void
    {
        $this->artist_display_name = '';
        $this->short_bio = '';
        $this->selected_styles = [];
        $this->custom_style_input = '';
        $this->portfolio_links = [
            ['platform' => 'Instagram', 'custom_platform' => '', 'url' => ''],
        ];
        $this->why_join_quirka = '';
        $this->sold_online_before = null;
        $this->previous_sales_channels = '';
        $this->marketplace_expectations = '';
        $this->accept_policy = false;
        $this->confirm_accuracy = false;
    }
}

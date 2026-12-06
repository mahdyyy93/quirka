<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreArtistApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isCustomer();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::applicationRules();
    }

    /**
     * @return array<string, mixed>
     */
    public static function applicationRules(): array
    {
        $bioMin = (int) config('artist_application.bio_min_length', 15);
        $bioMax = (int) config('artist_application.bio_max_length', 1000);

        return [
            'artist_display_name' => ['required', 'string', 'min:2', 'max:120'],
            'short_bio' => ['required', 'string', "min:{$bioMin}", "max:{$bioMax}"],
            'artistic_styles' => ['required', 'array', 'min:1', 'max:15'],
            'artistic_styles.*' => ['required', 'string', 'min:2', 'max:60'],
            'portfolio_links' => ['required', 'array', 'min:1', 'max:10'],
            'portfolio_links.*.platform' => ['required', 'string', 'min:2', 'max:60'],
            'portfolio_links.*.url' => ['required', 'string', 'max:500', 'url:http,https'],
            'why_join_quirka' => ['required', 'string', 'min:10', 'max:2000'],
            'sold_online_before' => ['required', 'boolean'],
            'previous_sales_channels' => ['nullable', 'string', 'max:500'],
            'marketplace_expectations' => ['required', 'string', 'min:10', 'max:2000'],
            'accept_policy' => ['accepted'],
            'confirm_accuracy' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function applicationMessages(): array
    {
        return [
            'artistic_styles.required' => 'Please select or enter at least one artistic style.',
            'artistic_styles.min' => 'Please select or enter at least one artistic style.',
            'portfolio_links.required' => 'Please provide at least one external social media or portfolio link.',
            'portfolio_links.min' => 'Please provide at least one external social media or portfolio link.',
            'portfolio_links.*.platform.required' => 'Please specify the platform name for each portfolio link.',
            'portfolio_links.*.url.required' => 'Please enter a URL for each portfolio link.',
            'portfolio_links.*.url.url' => 'Please enter a valid URL starting with http:// or https://.',
            'accept_policy.accepted' => "You must read and agree to Quirka's Artist Policy before submitting.",
            'confirm_accuracy.accepted' => 'You must confirm the accuracy of your information and artwork rights.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::applicationMessages();
    }
}

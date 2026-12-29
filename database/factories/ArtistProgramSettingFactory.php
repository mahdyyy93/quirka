<?php

namespace Database\Factories;

use App\Models\ArtistProgramSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArtistProgramSetting>
 */
class ArtistProgramSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'founding_artist_limit' => ArtistProgramSetting::DEFAULT_FOUNDING_ARTIST_LIMIT,
        ];
    }
}

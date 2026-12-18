<?php

namespace Tests\Feature\Verification;

use App\Models\OneTimeCode;
use App\Services\Auth\OneTimeCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OneTimeCodesTest extends TestCase
{
    use RefreshDatabase;

    private function codes(): OneTimeCodes
    {
        return app(OneTimeCodes::class);
    }

    public function test_a_code_verifies_once_and_is_stored_hashed(): void
    {
        $code = $this->codes()->issue('login', 'email', 'a@example.com');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertNotSame($code, OneTimeCode::first()->code_hash);
        $this->assertTrue($this->codes()->verify('login', 'a@example.com', $code));
        $this->assertFalse($this->codes()->verify('login', 'a@example.com', $code));
    }

    public function test_a_code_is_bound_to_its_purpose_and_destination(): void
    {
        $code = $this->codes()->issue('login', 'email', 'a@example.com');

        $this->assertFalse($this->codes()->verify('login', 'b@example.com', $code));
        $this->assertFalse($this->codes()->verify('phone_verification', 'a@example.com', $code));
    }

    public function test_an_expired_code_is_refused(): void
    {
        $code = $this->codes()->issue('login', 'email', 'a@example.com');

        $this->travel(OneTimeCodes::TTL_MINUTES + 1)->minutes();

        $this->assertFalse($this->codes()->verify('login', 'a@example.com', $code));
    }

    public function test_the_code_locks_after_too_many_wrong_guesses(): void
    {
        $code = $this->codes()->issue('login', 'email', 'a@example.com');
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < OneTimeCodes::MAX_ATTEMPTS; $i++) {
            $this->assertFalse($this->codes()->verify('login', 'a@example.com', $wrong));
        }

        $this->assertFalse($this->codes()->verify('login', 'a@example.com', $code));
    }

    public function test_issuing_a_new_code_invalidates_the_previous_one(): void
    {
        $first = $this->codes()->issue('login', 'email', 'a@example.com');
        $second = $this->codes()->issue('login', 'email', 'a@example.com');

        if ($first !== $second) {
            $this->assertFalse($this->codes()->verify('login', 'a@example.com', $first));
        }
        $this->assertTrue($this->codes()->verify('login', 'a@example.com', $second));
    }
}

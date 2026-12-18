<?php

namespace Tests\Unit;

use App\Support\EgyptianPhone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EgyptianPhoneTest extends TestCase
{
    /**
     * @return array<string, array{string, string|null}>
     */
    public static function numbers(): array
    {
        return [
            'local' => ['01012345678', '+201012345678'],
            'local with spaces' => ['011 2345 6789', '+201123456789'],
            'e164' => ['+201212345678', '+201212345678'],
            'international prefix' => ['00201512345678', '+201512345678'],
            'country code without plus' => ['201012345678', '+201012345678'],
            'landline' => ['0223456789', null],
            'unknown mobile prefix' => ['01312345678', null],
            'too short' => ['0101234567', null],
            'not a number' => ['phone', null],
        ];
    }

    #[DataProvider('numbers')]
    public function test_it_normalizes_egyptian_mobile_numbers_to_e164(string $input, ?string $expected): void
    {
        $this->assertSame($expected, EgyptianPhone::normalize($input));
    }

    public function test_it_formats_for_display(): void
    {
        $this->assertSame('010 1234 5678', EgyptianPhone::display('+201012345678'));
    }
}

<?php

declare(strict_types=1);

namespace Zipline\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Zipline\ShortCode;

final class ShortCodeTest extends TestCase
{
    #[Test]
    public function it_generates_codes_of_the_requested_length(): void
    {
        self::assertSame(6, strlen(ShortCode::generate()));
        self::assertSame(10, strlen(ShortCode::generate(10)));
    }

    #[Test]
    public function generated_codes_avoid_ambiguous_characters(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $code = ShortCode::generate(12);
            self::assertDoesNotMatchRegularExpression('/[0O1lI]/', $code);
        }
    }

    #[Test]
    public function generated_codes_are_always_valid(): void
    {
        for ($i = 0; $i < 50; $i++) {
            self::assertTrue(ShortCode::isValid(ShortCode::generate()));
        }
    }

    #[Test]
    public function it_rejects_invalid_codes(): void
    {
        self::assertFalse(ShortCode::isValid(''));
        self::assertFalse(ShortCode::isValid('has space'));
        self::assertFalse(ShortCode::isValid('slash/code'));
        self::assertFalse(ShortCode::isValid(str_repeat('a', 33)));
    }
}

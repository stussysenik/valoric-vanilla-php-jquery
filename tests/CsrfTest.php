<?php

declare(strict_types=1);

namespace Valoric\Tests;

use PHPUnit\Framework\TestCase;
use Valoric\Csrf;

final class CsrfTest extends TestCase
{
    public function testGenerateFormat(): void
    {
        $token = Csrf::generate();
        $this->assertStringStartsWith('csrf-', $token);
        $this->assertEquals(37, strlen($token)); // "csrf-" + 32 hex chars
        $this->assertTrue(Csrf::isValidFormat($token));
    }

    public function testGenerateIsUnique(): void
    {
        $tokens = [];
        for ($i = 0; $i < 100; $i++) {
            $tokens[] = Csrf::generate();
        }
        $this->assertEquals(100, count(array_unique($tokens)));
    }

    public function testValidateAcceptsMatchingToken(): void
    {
        $token = Csrf::generate();
        $this->assertTrue(Csrf::validate($token, $token));
    }

    public function testValidateRejectsWrongToken(): void
    {
        $expected = Csrf::generate();
        $provided = Csrf::generate();
        $this->assertFalse(Csrf::validate($provided, $expected));
    }

    public function testValidateRejectsNull(): void
    {
        $this->assertFalse(Csrf::validate(null, Csrf::generate()));
    }

    public function testValidateRejectsEmpty(): void
    {
        $this->assertFalse(Csrf::validate('', Csrf::generate()));
    }

    public function testValidateRejectsWrongPrefix(): void
    {
        $token = 'notcsrf-' . bin2hex(random_bytes(16));
        $this->assertFalse(Csrf::validate($token, $token));
    }

    public function testValidateRejectsWrongLength(): void
    {
        $short = 'csrf-' . bin2hex(random_bytes(8)); // too short
        $this->assertFalse(Csrf::validate($short, $short));

        $long = 'csrf-' . bin2hex(random_bytes(20)); // too long
        $this->assertFalse(Csrf::validate($long, $long));
    }

    public function testValidateRejectsExpectedEmpty(): void
    {
        $this->assertFalse(Csrf::validate(Csrf::generate(), ''));
    }

    public function testIsValidFormatRejectsInvalid(): void
    {
        $this->assertFalse(Csrf::isValidFormat(null));
        $this->assertFalse(Csrf::isValidFormat(''));
        $this->assertFalse(Csrf::isValidFormat('not-csrf'));
        $this->assertFalse(Csrf::isValidFormat('csrf-tooshort'));
        $this->assertFalse(Csrf::isValidFormat('sess-' . bin2hex(random_bytes(16)))); // wrong prefix
        $this->assertFalse(Csrf::isValidFormat('csrf-zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz')); // not hex
    }

    public function testIsValidFormatAcceptsValid(): void
    {
        $this->assertTrue(Csrf::isValidFormat('csrf-' . bin2hex(random_bytes(16))));
        $this->assertTrue(Csrf::isValidFormat('csrf-0123456789abcdef0123456789abcdef'));
    }

    public function testTimingSafeComparison(): void
    {
        // Ensure hash_equals is used — two tokens differing by one char should not match
        $token = Csrf::generate();
        $mutated = substr($token, 0, -1) . (str_ends_with($token, 'a') ? 'b' : 'a');
        $this->assertFalse(Csrf::validate($mutated, $token));
    }
}

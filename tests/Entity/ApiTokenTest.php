<?php declare(strict_types=1);

/*
 * This file is part of Packagist.
 *
 * (c) Jordi Boggiano <j.boggiano@seld.be>
 *     Nils Adermann <naderman@naderman.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Entity;

use App\Entity\ApiToken;
use PHPUnit\Framework\TestCase;

final class ApiTokenTest extends TestCase
{
    public function testGenerate(): void
    {
        $token = ApiToken::generate();

        self::assertSame(40, strlen($token->rawToken));
        self::assertTrue(ctype_xdigit($token->rawToken));
    }

    public function testGenerateIsUnique(): void
    {
        self::assertNotSame(ApiToken::generate()->rawToken, ApiToken::generate()->rawToken);
    }

    public function testFromString(): void
    {
        $token = ApiToken::fromString('abc123');

        self::assertSame('abc123', $token->rawToken);
    }

    public function testPrefixedMain(): void
    {
        $token = ApiToken::fromString('abc123');
        $prefixed = $token->prefixed('main');

        self::assertStringStartsWith('pkgo_mat_', $prefixed);
        self::assertStringStartsWith('pkgo_mat_abc123', $prefixed);
        self::assertSame(9 + 6 + 8, strlen($prefixed));
    }

    public function testPrefixedSafe(): void
    {
        $token = ApiToken::fromString('abc123');
        $prefixed = $token->prefixed('safe');

        self::assertStringStartsWith('pkgo_sat_', $prefixed);
        self::assertStringStartsWith('pkgo_sat_abc123', $prefixed);
    }

    public function testPrefixedRoundtrip(): void
    {
        $token = ApiToken::generate();
        $prefixed = $token->prefixed('main');
        $parsed = ApiToken::fromUserInput($prefixed);

        self::assertNotNull($parsed);
        self::assertSame($token->rawToken, $parsed->rawToken);
    }

    public function testPrefixedSafeRoundtrip(): void
    {
        $token = ApiToken::generate();
        $prefixed = $token->prefixed('safe');
        $parsed = ApiToken::fromUserInput($prefixed);

        self::assertNotNull($parsed);
        self::assertSame($token->rawToken, $parsed->rawToken);
    }

    public function testFromUserInputLegacyToken(): void
    {
        $parsed = ApiToken::fromUserInput('abcdef1234567890abcdef1234567890abcdef12');

        self::assertNotNull($parsed);
        self::assertSame('abcdef1234567890abcdef1234567890abcdef12', $parsed->rawToken);
    }

    public function testFromUserInputInvalidChecksum(): void
    {
        $token = ApiToken::fromString('abc123');
        $prefixed = $token->prefixed('main');

        // Corrupt the checksum
        $corrupted = substr($prefixed, 0, -8) . '00000000';

        self::assertNull(ApiToken::fromUserInput($corrupted));
    }

    public function testFromUserInputTooShort(): void
    {
        self::assertNull(ApiToken::fromUserInput('pkgo_mat_12345678'));
        self::assertNull(ApiToken::fromUserInput('pkgo_mat_'));
    }

    public function testFromUserInputUnknownPrefix(): void
    {
        $parsed = ApiToken::fromUserInput('pkgo_xxx_something');

        self::assertNotNull($parsed);
        self::assertSame('pkgo_xxx_something', $parsed->rawToken);
    }

    public function testTypeLockFromUserInput(): void
    {
        $token = ApiToken::generate();
        $prefixed = $token->prefixed('main');
        $parsed = ApiToken::fromUserInput($prefixed);

        self::assertNotNull($parsed);
        // Same type works
        self::assertSame($prefixed, $parsed->prefixed('main'));

        // Different type throws
        $this->expectException(\LogicException::class);
        $parsed->prefixed('safe');
    }

    public function testNoTypeLockFromString(): void
    {
        $token = ApiToken::fromString('abc123');

        // Both types work on untyped tokens
        self::assertStringStartsWith('pkgo_mat_', $token->prefixed('main'));
        self::assertStringStartsWith('pkgo_sat_', $token->prefixed('safe'));
    }

    public function testNoTypeLockFromGenerate(): void
    {
        $token = ApiToken::generate();

        // Both types work on generated tokens
        self::assertStringStartsWith('pkgo_mat_', $token->prefixed('main'));
        self::assertStringStartsWith('pkgo_sat_', $token->prefixed('safe'));
    }

    public function testPrefixedInvalidType(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ApiToken::fromString('abc123')->prefixed('invalid');
    }

    public function testChecksumDiffersPerPrefix(): void
    {
        $token = ApiToken::fromString('abc123');

        self::assertNotSame($token->prefixed('main'), str_replace('pkgo_mat_', 'pkgo_sat_', $token->prefixed('main')));
        self::assertNotSame(
            substr($token->prefixed('main'), -8),
            substr($token->prefixed('safe'), -8),
        );
    }
}

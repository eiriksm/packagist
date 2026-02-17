<?php declare(strict_types=1);

namespace App\Entity;

class ApiToken
{
    private const PREFIXES = [
        'main' => 'pkgo_mat_',
        'safe' => 'pkgo_sat_',
    ];

    private const CHECKSUM_LENGTH = 8;

    private function __construct(
        public readonly string $rawToken,
        private readonly ?string $type = null,
    ) {
    }

    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(20)));
    }

    public static function fromString(string $rawToken): self
    {
        return new self($rawToken);
    }

    /**
     * Parses a token that may be in prefixed format (pkgo_mat_..., pkgo_sat_...).
     * Validates the checksum if a prefix is present.
     * Returns null if the checksum is invalid.
     */
    public static function fromUserInput(string $token): ?self
    {
        foreach (self::PREFIXES as $type => $prefix) {
            if (str_starts_with($token, $prefix)) {
                $withoutPrefix = substr($token, strlen($prefix));
                if (strlen($withoutPrefix) <= self::CHECKSUM_LENGTH) {
                    return null;
                }

                $rawToken = substr($withoutPrefix, 0, -self::CHECKSUM_LENGTH);
                $checksum = substr($withoutPrefix, -self::CHECKSUM_LENGTH);

                if ($checksum !== self::computeChecksum($prefix, $rawToken)) {
                    return null;
                }

                return new self($rawToken, $type);
            }
        }

        return new self($token);
    }

    public function prefixed(string $type): string
    {
        if ($this->type !== null && $this->type !== $type) {
            throw new \LogicException('Cannot produce a "'.$type.'" prefixed token from a "'.$this->type.'" token');
        }

        $prefix = self::PREFIXES[$type] ?? throw new \InvalidArgumentException('Unknown token type: '.$type);

        return $prefix . $this->rawToken . self::computeChecksum($prefix, $this->rawToken);
    }

    private static function computeChecksum(string $prefix, string $rawToken): string
    {
        return substr(str_pad(dechex(crc32($prefix . $rawToken)), 8, '0', STR_PAD_LEFT), 0, 8);
    }
}

<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * Hand-rolled UUIDv4 using the seeded Rng rather than random_bytes, so the
 * output is deterministic under a fixed seed. This makes the values _not_
 * cryptographically random — they must not be used as security tokens — but
 * for seed data that's the entire point: you want diffable SQL output.
 *
 * Bit layout follows RFC 4122 §4.4:
 *   - byte 6: top 4 bits = 0100 (version 4)
 *   - byte 8: top 2 bits = 10   (variant RFC 4122)
 */
final class UuidGenerator implements GeneratorInterface
{
    public function generate(int $rowIndex, array $context, Rng $rng): string
    {
        $bytes = [];
        for ($i = 0; $i < 16; $i++) {
            $bytes[] = $rng->intRange(0, 255);
        }
        $bytes[6] = ($bytes[6] & 0x0f) | 0x40;
        $bytes[8] = ($bytes[8] & 0x3f) | 0x80;

        $hex = '';
        foreach ($bytes as $b) {
            $hex .= str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
        }
        return substr($hex, 0, 8) . '-'
            . substr($hex, 8, 4) . '-'
            . substr($hex, 12, 4) . '-'
            . substr($hex, 16, 4) . '-'
            . substr($hex, 20, 12);
    }
}

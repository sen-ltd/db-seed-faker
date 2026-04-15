<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * first.last<NN>@example.com — uses the NameGenerator word lists so fake
 * emails correlate with the same plausible name space. The @example.com
 * domain is reserved by RFC 2606 which guarantees nothing accidentally
 * lands in a real mailbox.
 *
 * The trailing two-digit number is a disambiguator so N rows aren't
 * guaranteed to collide on the first+last pair, which matters for UNIQUE
 * constraints on email columns in the target schema.
 */
final class EmailGenerator implements GeneratorInterface
{
    public function generate(int $rowIndex, array $context, Rng $rng): string
    {
        $first = $rng->pick(NameGenerator::loadFirst());
        $last = $rng->pick(NameGenerator::loadLast());
        $user = strtolower($first) . '.' . strtolower($last) . $rng->intRange(10, 99);
        return $user . '@example.com';
    }
}

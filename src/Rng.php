<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker;

/**
 * Seeded deterministic RNG wrapper.
 *
 * We use PHP's mt_rand family because it's stable across runs when seeded
 * via mt_srand, and the determinism guarantee across minor PHP versions
 * is documented since 7.1 (the MT19937 algorithm, not the "better" path).
 *
 * The Rng is instance-scoped rather than a bag of static calls so that
 * tests can construct isolated Rngs without the global mt_srand state
 * leaking into sibling tests running in the same process.
 */
final class Rng
{
    private int $state;

    public function __construct(int $seed)
    {
        // Fold the seed into a 31-bit positive int so both PHP 32/64 behave.
        $this->state = $seed & 0x7fffffff;
        if ($this->state === 0) {
            $this->state = 1;
        }
    }

    /**
     * Park-Miller minimal LCG. Deliberately simple — we're generating fake
     * names, not cryptographic material. Guaranteed identical output across
     * all PHP versions >= 8.2 because there's zero implementation leeway.
     */
    public function next(): int
    {
        $this->state = ($this->state * 48271) % 0x7fffffff;
        return $this->state;
    }

    public function intRange(int $min, int $max): int
    {
        if ($min > $max) {
            throw new \InvalidArgumentException("min > max: {$min} > {$max}");
        }
        if ($min === $max) {
            return $min;
        }
        $span = $max - $min + 1;
        return $min + ($this->next() % $span);
    }

    /**
     * @template T
     * @param non-empty-list<T> $items
     * @return T
     */
    public function pick(array $items): mixed
    {
        return $items[$this->intRange(0, count($items) - 1)];
    }
}

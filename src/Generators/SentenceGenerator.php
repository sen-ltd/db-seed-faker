<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * Lorem-ipsum style sentence generator. Inline word list, first word
 * capitalized, trailing period. Reproducible under a fixed Rng seed.
 */
final class SentenceGenerator implements GeneratorInterface
{
    /** @var non-empty-list<string> */
    public const WORDS = [
        'lorem', 'ipsum', 'dolor', 'sit', 'amet', 'consectetur', 'adipiscing',
        'elit', 'sed', 'do', 'eiusmod', 'tempor', 'incididunt', 'ut', 'labore',
        'et', 'dolore', 'magna', 'aliqua', 'enim', 'ad', 'minim', 'veniam',
        'quis', 'nostrud', 'exercitation', 'ullamco', 'laboris', 'nisi', 'aliquip',
        'ex', 'ea', 'commodo', 'consequat', 'duis', 'aute', 'irure', 'in',
        'reprehenderit', 'voluptate', 'velit', 'esse', 'cillum', 'fugiat',
        'nulla', 'pariatur', 'excepteur', 'sint', 'occaecat', 'cupidatat',
    ];

    public function __construct(private readonly int $words = 6)
    {
        if ($words < 1) {
            throw new \InvalidArgumentException('sentence.words must be >= 1');
        }
    }

    public function generate(int $rowIndex, array $context, Rng $rng): string
    {
        $picked = [];
        for ($i = 0; $i < $this->words; $i++) {
            $picked[] = $rng->pick(self::WORDS);
        }
        /** @var string $first */
        $first = array_shift($picked);
        $first = strtoupper($first[0]) . substr($first, 1);
        array_unshift($picked, $first);
        return implode(' ', $picked) . '.';
    }
}

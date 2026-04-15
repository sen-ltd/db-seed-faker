<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * N sentences joined with a single space. Delegates to SentenceGenerator.
 */
final class ParagraphGenerator implements GeneratorInterface
{
    private readonly SentenceGenerator $sentence;

    public function __construct(private readonly int $sentences = 3, int $wordsPerSentence = 8)
    {
        if ($sentences < 1) {
            throw new \InvalidArgumentException('paragraph.sentences must be >= 1');
        }
        $this->sentence = new SentenceGenerator($wordsPerSentence);
    }

    public function generate(int $rowIndex, array $context, Rng $rng): string
    {
        $out = [];
        for ($i = 0; $i < $this->sentences; $i++) {
            $out[] = $this->sentence->generate($rowIndex, $context, $rng);
        }
        return implode(' ', $out);
    }
}

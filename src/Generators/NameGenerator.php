<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * Name generator — picks a random first name (and optionally last name)
 * from the tiny CC0 lists in data/. The files are lazy-loaded once per
 * process so tests exercising other generators don't pay for the I/O.
 *
 * The name lists are deliberately tiny (50 entries each) because the point
 * of seed data is pattern, not variety — if you need 10k distinct names,
 * use a real locale-aware library. Our job is "make the dashboard look
 * populated during a demo."
 */
final class NameGenerator implements GeneratorInterface
{
    /** @var list<string>|null */
    private static ?array $firstNames = null;

    /** @var list<string>|null */
    private static ?array $lastNames = null;

    public function __construct(private readonly bool $fullName = true)
    {
    }

    public function generate(int $rowIndex, array $context, Rng $rng): string
    {
        $first = $rng->pick(self::loadFirst());
        if (!$this->fullName) {
            return $first;
        }
        $last = $rng->pick(self::loadLast());
        return $first . ' ' . $last;
    }

    /** @return non-empty-list<string> */
    public static function loadFirst(): array
    {
        if (self::$firstNames === null) {
            self::$firstNames = self::loadFile('first-names.txt');
        }
        return self::$firstNames;
    }

    /** @return non-empty-list<string> */
    public static function loadLast(): array
    {
        if (self::$lastNames === null) {
            self::$lastNames = self::loadFile('last-names.txt');
        }
        return self::$lastNames;
    }

    /** @return non-empty-list<string> */
    private static function loadFile(string $name): array
    {
        $path = dirname(__DIR__, 2) . '/data/' . $name;
        if (!is_file($path)) {
            throw new \RuntimeException("name data file missing: {$path}");
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false || $lines === []) {
            throw new \RuntimeException("name data file empty: {$path}");
        }
        /** @var non-empty-list<string> $values */
        $values = array_values($lines);
        return $values;
    }
}

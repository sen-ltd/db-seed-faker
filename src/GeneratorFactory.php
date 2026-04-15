<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker;

use SenLtd\DbSeedFaker\Generators\DateTimeGenerator;
use SenLtd\DbSeedFaker\Generators\EmailGenerator;
use SenLtd\DbSeedFaker\Generators\EnumGenerator;
use SenLtd\DbSeedFaker\Generators\ForeignKeyGenerator;
use SenLtd\DbSeedFaker\Generators\GeneratorInterface;
use SenLtd\DbSeedFaker\Generators\IncrementGenerator;
use SenLtd\DbSeedFaker\Generators\NameGenerator;
use SenLtd\DbSeedFaker\Generators\NumberGenerator;
use SenLtd\DbSeedFaker\Generators\ParagraphGenerator;
use SenLtd\DbSeedFaker\Generators\SentenceGenerator;
use SenLtd\DbSeedFaker\Generators\UuidGenerator;

/**
 * Builds a GeneratorInterface from a column config row. This is the single
 * place that knows about the JSON shape of each generator kind — splitting
 * it out keeps ConfigLoader concerned with schema validation and the
 * Emitter concerned with SQL emission.
 */
final class GeneratorFactory
{
    /**
     * @param array<string, mixed> $column
     */
    public function build(array $column): GeneratorInterface
    {
        /** @var string $kind */
        $kind = $column['generator'];

        return match ($kind) {
            'increment' => new IncrementGenerator($this->intOrDefault($column, 'start', 1)),
            'number' => new NumberGenerator(
                $this->requiredInt($column, 'min'),
                $this->requiredInt($column, 'max'),
            ),
            'name' => new NameGenerator(),
            'email' => new EmailGenerator(),
            'sentence' => new SentenceGenerator($this->intOrDefault($column, 'words', 6)),
            'paragraph' => new ParagraphGenerator(
                $this->intOrDefault($column, 'sentences', 3),
                $this->intOrDefault($column, 'words', 8),
            ),
            'datetime' => new DateTimeGenerator(
                $this->requiredString($column, 'from'),
                $this->requiredString($column, 'to'),
            ),
            'uuid' => new UuidGenerator(),
            'foreign_key' => new ForeignKeyGenerator(
                $this->requiredString($column, 'table'),
                $this->requiredString($column, 'column'),
            ),
            'enum' => new EnumGenerator($this->requiredList($column, 'values')),
            default => throw new \InvalidArgumentException("unknown generator: {$kind}"),
        };
    }

    /**
     * @param array<string, mixed> $col
     */
    private function intOrDefault(array $col, string $key, int $default): int
    {
        if (!array_key_exists($key, $col)) {
            return $default;
        }
        if (!is_int($col[$key])) {
            throw new \InvalidArgumentException("{$key} must be an integer");
        }
        return $col[$key];
    }

    /**
     * @param array<string, mixed> $col
     */
    private function requiredInt(array $col, string $key): int
    {
        if (!isset($col[$key]) || !is_int($col[$key])) {
            throw new \InvalidArgumentException("{$key} is required and must be an integer");
        }
        return $col[$key];
    }

    /**
     * @param array<string, mixed> $col
     */
    private function requiredString(array $col, string $key): string
    {
        if (!isset($col[$key]) || !is_string($col[$key]) || $col[$key] === '') {
            throw new \InvalidArgumentException("{$key} is required and must be a non-empty string");
        }
        return $col[$key];
    }

    /**
     * @param array<string, mixed> $col
     * @return list<mixed>
     */
    private function requiredList(array $col, string $key): array
    {
        if (!isset($col[$key]) || !is_array($col[$key]) || $col[$key] === []) {
            throw new \InvalidArgumentException("{$key} is required and must be a non-empty array");
        }
        return array_values($col[$key]);
    }
}

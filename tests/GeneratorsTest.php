<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Tests;

use PHPUnit\Framework\TestCase;
use SenLtd\DbSeedFaker\Generators\DateTimeGenerator;
use SenLtd\DbSeedFaker\Generators\EmailGenerator;
use SenLtd\DbSeedFaker\Generators\EnumGenerator;
use SenLtd\DbSeedFaker\Generators\ForeignKeyGenerator;
use SenLtd\DbSeedFaker\Generators\IncrementGenerator;
use SenLtd\DbSeedFaker\Generators\NameGenerator;
use SenLtd\DbSeedFaker\Generators\NumberGenerator;
use SenLtd\DbSeedFaker\Generators\ParagraphGenerator;
use SenLtd\DbSeedFaker\Generators\SentenceGenerator;
use SenLtd\DbSeedFaker\Generators\UuidGenerator;
use SenLtd\DbSeedFaker\Rng;

final class GeneratorsTest extends TestCase
{
    public function testIncrementStartsAtStartAndAdvances(): void
    {
        $g = new IncrementGenerator(100);
        $rng = new Rng(1);
        $this->assertSame(100, $g->generate(0, [], $rng));
        $this->assertSame(101, $g->generate(1, [], $rng));
        $this->assertSame(105, $g->generate(5, [], $rng));
    }

    public function testIncrementDefaultStartIsOne(): void
    {
        $g = new IncrementGenerator();
        $this->assertSame(1, $g->generate(0, [], new Rng(1)));
    }

    public function testNumberStaysInRange(): void
    {
        $g = new NumberGenerator(10, 20);
        $rng = new Rng(7);
        for ($i = 0; $i < 100; $i++) {
            $v = $g->generate($i, [], $rng);
            $this->assertGreaterThanOrEqual(10, $v);
            $this->assertLessThanOrEqual(20, $v);
        }
    }

    public function testNumberRejectsInvertedRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new NumberGenerator(10, 5);
    }

    public function testNameReturnsFirstAndLast(): void
    {
        $g = new NameGenerator();
        $out = $g->generate(0, [], new Rng(123));
        $this->assertMatchesRegularExpression('/^[A-Z][a-z]+ [A-Z][a-z]+$/', $out);
    }

    public function testEmailEndsInExampleCom(): void
    {
        $g = new EmailGenerator();
        $out = $g->generate(0, [], new Rng(42));
        $this->assertStringEndsWith('@example.com', $out);
    }

    public function testSentenceHasPeriodAndRequestedWordCount(): void
    {
        $g = new SentenceGenerator(5);
        $out = $g->generate(0, [], new Rng(42));
        $this->assertStringEndsWith('.', $out);
        // Remove trailing period, count words.
        $body = substr($out, 0, -1);
        $this->assertCount(5, explode(' ', $body));
    }

    public function testParagraphHasRequestedSentenceCount(): void
    {
        $g = new ParagraphGenerator(3, 4);
        $out = $g->generate(0, [], new Rng(42));
        // Count periods.
        $this->assertSame(3, substr_count($out, '.'));
    }

    public function testDatetimeIsWithinRange(): void
    {
        $g = new DateTimeGenerator('2024-01-01', '2024-12-31');
        $rng = new Rng(7);
        for ($i = 0; $i < 50; $i++) {
            $v = $g->generate($i, [], $rng);
            $this->assertMatchesRegularExpression('/^2024-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $v);
        }
    }

    public function testDatetimeRejectsInvertedRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DateTimeGenerator('2026-01-01', '2024-01-01');
    }

    public function testUuidFormatAndVersionBits(): void
    {
        $g = new UuidGenerator();
        $out = $g->generate(0, [], new Rng(12345));
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $out,
        );
    }

    public function testForeignKeyPicksExistingValue(): void
    {
        $g = new ForeignKeyGenerator('users', 'id');
        $context = [
            'users' => [
                ['id' => 1],
                ['id' => 2],
                ['id' => 3],
            ],
        ];
        $v = $g->generate(0, $context, new Rng(1));
        $this->assertContains($v, [1, 2, 3]);
    }

    public function testForeignKeyMissingTableFails(): void
    {
        $g = new ForeignKeyGenerator('users', 'id');
        $this->expectException(\RuntimeException::class);
        $g->generate(0, [], new Rng(1));
    }

    public function testEnumPicksFromValues(): void
    {
        $g = new EnumGenerator(['a', 'b', 'c']);
        $rng = new Rng(7);
        for ($i = 0; $i < 20; $i++) {
            $this->assertContains($g->generate($i, [], $rng), ['a', 'b', 'c']);
        }
    }

    public function testEnumRejectsEmpty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new EnumGenerator([]);
    }
}

<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Tests;

use PHPUnit\Framework\TestCase;
use SenLtd\DbSeedFaker\ConfigLoader;

final class ConfigLoaderTest extends TestCase
{
    public function testSampleFixtureLoads(): void
    {
        $loader = new ConfigLoader();
        $config = $loader->load(__DIR__ . '/fixtures/sample.json');

        $this->assertCount(2, $config['tables']);
        $this->assertSame('users', $config['tables'][0]['name']);
        $this->assertSame(3, $config['tables'][0]['count']);
        $this->assertSame('posts', $config['tables'][1]['name']);
    }

    public function testInvalidJson(): void
    {
        $loader = new ConfigLoader();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/invalid JSON/');
        $loader->parse('{not json');
    }

    public function testMissingTablesKey(): void
    {
        $loader = new ConfigLoader();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/tables/');
        $loader->parse('{}');
    }

    public function testDuplicateTableName(): void
    {
        $loader = new ConfigLoader();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/duplicate table/');
        $loader->parse(json_encode([
            'tables' => [
                ['name' => 'a', 'count' => 1, 'columns' => [['name' => 'id', 'type' => 'int', 'generator' => 'increment']]],
                ['name' => 'a', 'count' => 1, 'columns' => [['name' => 'id', 'type' => 'int', 'generator' => 'increment']]],
            ],
        ], JSON_THROW_ON_ERROR));
    }

    public function testForeignKeyMustReferenceEarlierTable(): void
    {
        $loader = new ConfigLoader();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/must be declared before/');
        $loader->parse(json_encode([
            'tables' => [
                [
                    'name' => 'posts',
                    'count' => 1,
                    'columns' => [
                        ['name' => 'user_id', 'type' => 'int', 'generator' => 'foreign_key', 'table' => 'users', 'column' => 'id'],
                    ],
                ],
                [
                    'name' => 'users',
                    'count' => 1,
                    'columns' => [['name' => 'id', 'type' => 'int', 'generator' => 'increment']],
                ],
            ],
        ], JSON_THROW_ON_ERROR));
    }

    public function testUnknownGeneratorRejected(): void
    {
        $loader = new ConfigLoader();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/generator must be one of/');
        $loader->parse(json_encode([
            'tables' => [[
                'name' => 'x', 'count' => 1,
                'columns' => [['name' => 'c', 'type' => 'int', 'generator' => 'nope']],
            ]],
        ], JSON_THROW_ON_ERROR));
    }

    public function testNegativeCountRejected(): void
    {
        $loader = new ConfigLoader();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/non-negative/');
        $loader->parse(json_encode([
            'tables' => [[
                'name' => 'x', 'count' => -1,
                'columns' => [['name' => 'c', 'type' => 'int', 'generator' => 'increment']],
            ]],
        ], JSON_THROW_ON_ERROR));
    }

    public function testMissingConfigFile(): void
    {
        $loader = new ConfigLoader();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/not found/');
        $loader->load('/nope/does/not/exist.json');
    }
}

<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Tests;

use PHPUnit\Framework\TestCase;
use SenLtd\DbSeedFaker\ConfigLoader;
use SenLtd\DbSeedFaker\Emitter;
use SenLtd\DbSeedFaker\Escaper;
use SenLtd\DbSeedFaker\GeneratorFactory;
use SenLtd\DbSeedFaker\Rng;

final class EmitterTest extends TestCase
{
    private function renderSample(string $dialect, int $seed): string
    {
        $config = (new ConfigLoader())->load(__DIR__ . '/fixtures/sample.json');
        $escaper = new Escaper($dialect);
        $emitter = new Emitter($escaper, new GeneratorFactory());
        $rng = new Rng($seed);
        $buf = '';
        $emitter->emit($config, $rng, static function (string $s) use (&$buf): void {
            $buf .= $s;
        });
        return $buf;
    }

    public function testDeterministicOutputForSameSeed(): void
    {
        $a = $this->renderSample('mysql', 42);
        $b = $this->renderSample('mysql', 42);
        $this->assertSame($a, $b);
    }

    public function testDifferentSeedProducesDifferentOutput(): void
    {
        $a = $this->renderSample('mysql', 1);
        $b = $this->renderSample('mysql', 2);
        $this->assertNotSame($a, $b);
    }

    public function testMysqlUsesBackticks(): void
    {
        $sql = $this->renderSample('mysql', 42);
        $this->assertStringContainsString('INSERT INTO `users`', $sql);
        $this->assertStringContainsString('`id`', $sql);
        $this->assertStringNotContainsString('"users"', $sql);
    }

    public function testPostgresUsesDoubleQuotes(): void
    {
        $sql = $this->renderSample('postgres', 42);
        $this->assertStringContainsString('INSERT INTO "users"', $sql);
        $this->assertStringNotContainsString('`users`', $sql);
    }

    public function testSqliteUsesDoubleQuotes(): void
    {
        $sql = $this->renderSample('sqlite', 42);
        $this->assertStringContainsString('INSERT INTO "users"', $sql);
    }

    public function testRowCountMatchesConfig(): void
    {
        $sql = $this->renderSample('mysql', 42);
        // sample.json: 3 users + 5 posts.
        $this->assertSame(3, substr_count($sql, 'INSERT INTO `users`'));
        $this->assertSame(5, substr_count($sql, 'INSERT INTO `posts`'));
    }

    public function testForeignKeyReferencesExistingUserIds(): void
    {
        $sql = $this->renderSample('mysql', 42);
        // The users table used increment starting at 1, so user ids are 1, 2, 3.
        // Every posts row's user_id should be one of those.
        preg_match_all('/INSERT INTO `posts` \(`id`, `user_id`, `title`, `created_at`\) VALUES \(\d+, (\d+),/', $sql, $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $userId) {
            $this->assertContains((int) $userId, [1, 2, 3]);
        }
    }

    public function testEmptyTableCountEmitsNoInserts(): void
    {
        $json = json_encode([
            'tables' => [[
                'name' => 'empty',
                'count' => 0,
                'columns' => [['name' => 'id', 'type' => 'int', 'generator' => 'increment']],
            ]],
        ], JSON_THROW_ON_ERROR);
        $config = (new ConfigLoader())->parse($json);
        $emitter = new Emitter(new Escaper('mysql'), new GeneratorFactory());
        $buf = '';
        $emitter->emit($config, new Rng(1), static function (string $s) use (&$buf): void {
            $buf .= $s;
        });
        $this->assertStringNotContainsString('INSERT INTO', $buf);
    }
}

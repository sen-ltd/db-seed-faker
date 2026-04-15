<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Tests;

use PHPUnit\Framework\TestCase;
use SenLtd\DbSeedFaker\Cli;

final class CliTest extends TestCase
{
    /**
     * @return array{0:int,1:string,2:string}
     */
    private function runCli(array $argv): array
    {
        $out = '';
        $err = '';
        $cli = new Cli();
        $code = $cli->run(
            $argv,
            static function (string $s) use (&$out): void { $out .= $s; },
            static function (string $s) use (&$err): void { $err .= $s; },
        );
        return [$code, $out, $err];
    }

    public function testHelp(): void
    {
        [$code, $out] = $this->runCli(['--help']);
        $this->assertSame(0, $code);
        $this->assertStringContainsString('db-seed-faker', $out);
    }

    public function testVersion(): void
    {
        [$code, $out] = $this->runCli(['--version']);
        $this->assertSame(0, $code);
        $this->assertStringContainsString('db-seed-faker 0.1.0', $out);
    }

    public function testMissingConfigArg(): void
    {
        [$code, , $err] = $this->runCli([]);
        $this->assertSame(Cli::EXIT_BAD, $code);
        $this->assertStringContainsString('usage:', $err);
    }

    public function testBadDialect(): void
    {
        [$code] = $this->runCli(['foo.json', '--dialect', 'oracle']);
        $this->assertSame(Cli::EXIT_BAD, $code);
    }

    public function testBadSeedFlag(): void
    {
        [$code] = $this->runCli(['foo.json', '--seed', 'abc']);
        $this->assertSame(Cli::EXIT_BAD, $code);
    }

    public function testMissingFile(): void
    {
        [$code, , $err] = $this->runCli(['/nope/missing.json']);
        $this->assertSame(Cli::EXIT_CFG, $code);
        $this->assertStringContainsString('not found', $err);
    }

    public function testRunsSampleFixtureEndToEnd(): void
    {
        [$code, $out] = $this->runCli([__DIR__ . '/fixtures/sample.json', '--dialect', 'postgres', '--seed', '42']);
        $this->assertSame(0, $code);
        $this->assertStringContainsString('INSERT INTO "users"', $out);
        $this->assertStringContainsString('INSERT INTO "posts"', $out);
    }

    public function testWritesOutputFile(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'seed') . '.sql';
        try {
            [$code] = $this->runCli([__DIR__ . '/fixtures/sample.json', '--out', $tmp, '--seed', '42']);
            $this->assertSame(0, $code);
            $this->assertFileExists($tmp);
            $content = file_get_contents($tmp);
            $this->assertNotFalse($content);
            $this->assertStringContainsString('INSERT INTO', $content);
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    public function testUnknownFlagFails(): void
    {
        [$code] = $this->runCli(['foo.json', '--nope']);
        $this->assertSame(Cli::EXIT_BAD, $code);
    }
}

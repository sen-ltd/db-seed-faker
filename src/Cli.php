<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker;

/**
 * CLI entrypoint.
 *
 * Exit codes:
 *   0  success
 *   1  config / io error (file not found, invalid JSON, unreadable)
 *   2  bad args
 */
final class Cli
{
    public const EXIT_OK = 0;
    public const EXIT_CFG = 1;
    public const EXIT_BAD = 2;

    public const VERSION = '0.1.0';

    /**
     * @param list<string> $argv
     * @param callable(string):void $stdout
     * @param callable(string):void $stderr
     */
    public function run(array $argv, callable $stdout, callable $stderr): int
    {
        $opts = $this->parseArgs($argv);
        if (is_int($opts)) {
            if ($opts === self::EXIT_BAD) {
                $stderr("bad arguments — try --help\n");
            }
            return $opts;
        }

        if ($opts['help']) {
            $stdout($this->helpText());
            return self::EXIT_OK;
        }
        if ($opts['version']) {
            $stdout('db-seed-faker ' . self::VERSION . "\n");
            return self::EXIT_OK;
        }

        if ($opts['config'] === null) {
            $stderr("usage: db-seed-faker <config.json> [--dialect mysql|postgres|sqlite] [--seed N] [--out seed.sql]\n");
            return self::EXIT_BAD;
        }

        try {
            $config = (new ConfigLoader())->load($opts['config']);
        } catch (\RuntimeException $e) {
            $stderr($e->getMessage() . "\n");
            return self::EXIT_CFG;
        }

        try {
            $escaper = new Escaper($opts['dialect']);
        } catch (\InvalidArgumentException $e) {
            $stderr($e->getMessage() . "\n");
            return self::EXIT_BAD;
        }

        $rng = new Rng($opts['seed']);
        $factory = new GeneratorFactory();
        $emitter = new Emitter($escaper, $factory);

        // Buffer to memory then fsync once if --out, stream to stdout otherwise.
        if ($opts['out'] !== null) {
            $buffer = '';
            $writer = static function (string $chunk) use (&$buffer): void {
                $buffer .= $chunk;
            };
            try {
                $emitter->emit($config, $rng, $writer);
            } catch (\RuntimeException | \InvalidArgumentException $e) {
                $stderr($e->getMessage() . "\n");
                return self::EXIT_CFG;
            }
            $ok = file_put_contents($opts['out'], $buffer);
            if ($ok === false) {
                $stderr("cannot write output: {$opts['out']}\n");
                return self::EXIT_CFG;
            }
            return self::EXIT_OK;
        }

        try {
            $emitter->emit($config, $rng, $stdout);
        } catch (\RuntimeException | \InvalidArgumentException $e) {
            $stderr($e->getMessage() . "\n");
            return self::EXIT_CFG;
        }
        return self::EXIT_OK;
    }

    /**
     * @param list<string> $argv
     * @return array{config:?string,dialect:string,seed:int,out:?string,help:bool,version:bool}|int
     */
    public function parseArgs(array $argv)
    {
        $config = null;
        $dialect = 'mysql';
        $seed = 1;
        $out = null;
        $help = false;
        $version = false;
        $positional = [];

        $take = static function (array $argv, int &$i): ?string {
            $i++;
            return $argv[$i] ?? null;
        };

        $n = count($argv);
        for ($i = 0; $i < $n; $i++) {
            $a = $argv[$i];
            switch ($a) {
                case '-h':
                case '--help':
                    $help = true;
                    break;
                case '-V':
                case '--version':
                    $version = true;
                    break;
                case '--dialect':
                    $v = $take($argv, $i);
                    if ($v === null || !in_array($v, ['mysql', 'postgres', 'sqlite'], true)) {
                        return self::EXIT_BAD;
                    }
                    $dialect = $v;
                    break;
                case '--seed':
                    $v = $take($argv, $i);
                    if ($v === null || !preg_match('/^-?\d+$/', $v)) {
                        return self::EXIT_BAD;
                    }
                    $seed = (int) $v;
                    break;
                case '--out':
                    $v = $take($argv, $i);
                    if ($v === null || $v === '') {
                        return self::EXIT_BAD;
                    }
                    $out = $v;
                    break;
                default:
                    if (str_starts_with($a, '--') || (strlen($a) > 1 && $a[0] === '-')) {
                        return self::EXIT_BAD;
                    }
                    $positional[] = $a;
            }
        }

        if (count($positional) >= 1) {
            $config = $positional[0];
        }
        if (count($positional) > 1) {
            return self::EXIT_BAD;
        }

        return [
            'config' => $config,
            'dialect' => $dialect,
            'seed' => $seed,
            'out' => $out,
            'help' => $help,
            'version' => $version,
        ];
    }

    private function helpText(): string
    {
        return <<<HELP
db-seed-faker — generate dialect-aware SQL seed data from a JSON config

Usage:
  db-seed-faker <config.json> [options]

Options:
  --dialect NAME    mysql (default) | postgres | sqlite
  --seed N          deterministic RNG seed (default 1)
  --out FILE        write SQL to FILE instead of stdout
  -h, --help        print this help
  -V, --version     print version

Generators:
  increment, number, name, email, sentence, paragraph,
  datetime, uuid, foreign_key, enum

Exit codes:
  0  success
  1  config error / IO error
  2  bad arguments

Example:
  db-seed-faker seed.json --dialect postgres --seed 42 --out seed.sql

HELP;
    }
}

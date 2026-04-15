<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Tests;

use PHPUnit\Framework\TestCase;
use SenLtd\DbSeedFaker\Escaper;

final class EscaperTest extends TestCase
{
    public function testStringDoublesSingleQuote(): void
    {
        $e = new Escaper('mysql');
        $this->assertSame("'O''Reilly'", $e->literal("O'Reilly"));
    }

    public function testNullLiteral(): void
    {
        $e = new Escaper('postgres');
        $this->assertSame('NULL', $e->literal(null));
    }

    public function testIntLiteral(): void
    {
        $e = new Escaper('sqlite');
        $this->assertSame('42', $e->literal(42));
    }

    public function testBoolLiteralDialectSpecific(): void
    {
        $this->assertSame('TRUE', (new Escaper('postgres'))->literal(true));
        $this->assertSame('1', (new Escaper('mysql'))->literal(true));
        $this->assertSame('0', (new Escaper('sqlite'))->literal(false));
    }

    public function testMysqlIdentifierUsesBackticks(): void
    {
        $e = new Escaper('mysql');
        $this->assertSame('`users`', $e->ident('users'));
    }

    public function testPostgresIdentifierUsesDoubleQuotes(): void
    {
        $e = new Escaper('postgres');
        $this->assertSame('"users"', $e->ident('users'));
    }

    public function testSqliteIdentifierUsesDoubleQuotes(): void
    {
        $e = new Escaper('sqlite');
        $this->assertSame('"users"', $e->ident('users'));
    }

    public function testNulByteRejected(): void
    {
        $e = new Escaper('mysql');
        $this->expectException(\InvalidArgumentException::class);
        $e->literal("bad\0value");
    }

    public function testUnknownDialectRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Escaper('oracle');
    }
}

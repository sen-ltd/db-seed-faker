<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * Random datetime between two inclusive bounds, emitted as
 * "YYYY-MM-DD HH:MM:SS" which every supported dialect accepts:
 *   MySQL DATETIME, Postgres TIMESTAMP, SQLite TEXT-as-datetime.
 *
 * Both bounds are parsed with DateTimeImmutable's forgiving constructor and
 * converted to Unix timestamps; the random point is picked inside the integer
 * range and re-formatted. Timezone is the PHP default (usually UTC in the
 * container). A future improvement could expose an explicit timezone knob,
 * but for seed data people overwhelmingly want UTC and don't want to think.
 */
final class DateTimeGenerator implements GeneratorInterface
{
    private readonly int $fromTs;
    private readonly int $toTs;

    public function __construct(string $from, string $to)
    {
        try {
            $fromDt = new \DateTimeImmutable($from);
            $toDt = new \DateTimeImmutable($to);
        } catch (\Exception $e) {
            throw new \InvalidArgumentException('datetime.from/to must be parseable: ' . $e->getMessage());
        }
        $this->fromTs = $fromDt->getTimestamp();
        $this->toTs = $toDt->getTimestamp();
        if ($this->fromTs > $this->toTs) {
            throw new \InvalidArgumentException('datetime.from must be <= datetime.to');
        }
    }

    public function generate(int $rowIndex, array $context, Rng $rng): string
    {
        $ts = $rng->intRange($this->fromTs, $this->toTs);
        return date('Y-m-d H:i:s', $ts);
    }
}

# db-seed-faker

A small PHP CLI that generates dialect-aware SQL seed data from a tiny JSON config. No faker, no ORM, no external YAML — just `json_decode`, a registry of hand-rolled generators, and the same quote-doubling escape rule you'd use to write safe SQL by hand.

> Laravel has seeders. Rails has factories. Django has fixtures. What if you just have a fresh Postgres schema and want 50 users plus 200 posts to populate a dashboard demo?

## What it does

```
db-seed-faker <config.json> [--dialect mysql|postgres|sqlite] [--seed N] [--out seed.sql]
```

Reads a JSON config describing tables and columns, walks them in declared order, and emits `INSERT INTO ...` statements per row. Foreign-key columns pick from previously-generated parent rows. Output is deterministic under `--seed N`.

## Generators

| Generator     | Config keys                                  |
|---------------|----------------------------------------------|
| `increment`   | `start` (default 1)                          |
| `number`      | `min`, `max`                                 |
| `name`        | (none — first+last from CC0 list of 50)      |
| `email`       | (none — `first.last<NN>@example.com`)        |
| `sentence`    | `words` (default 6)                          |
| `paragraph`   | `sentences`, `words`                         |
| `datetime`    | `from`, `to` (anything `DateTimeImmutable` accepts) |
| `uuid`        | (none — seeded UUIDv4)                       |
| `foreign_key` | `table`, `column` (must be declared earlier) |
| `enum`        | `values` (non-empty array of strings/ints)   |

## Example config

```json
{
  "tables": [
    {
      "name": "users",
      "count": 50,
      "columns": [
        {"name": "id", "type": "int", "generator": "increment", "start": 1},
        {"name": "name", "type": "string", "generator": "name"},
        {"name": "email", "type": "string", "generator": "email"},
        {"name": "role", "type": "string", "generator": "enum", "values": ["admin", "user", "guest"]},
        {"name": "age", "type": "int", "generator": "number", "min": 18, "max": 99}
      ]
    },
    {
      "name": "posts",
      "count": 200,
      "columns": [
        {"name": "id", "type": "int", "generator": "increment", "start": 1},
        {"name": "user_id", "type": "int", "generator": "foreign_key", "table": "users", "column": "id"},
        {"name": "title", "type": "string", "generator": "sentence", "words": 5},
        {"name": "body", "type": "text", "generator": "paragraph", "sentences": 3},
        {"name": "created_at", "type": "datetime", "generator": "datetime", "from": "2024-01-01", "to": "2026-04-01"}
      ]
    }
  ]
}
```

## Run with Docker

```bash
docker build -t db-seed-faker .
docker run --rm -v $(pwd):/work db-seed-faker /work/seed.json --dialect postgres --seed 42 > seed.sql
psql -f seed.sql mydb
```

## Dialects

| Dialect    | Identifier quoting | Bool literal |
|------------|--------------------|--------------|
| `mysql`    | `` `backticks` ``  | `1` / `0`    |
| `postgres` | `"double"`         | `TRUE` / `FALSE` |
| `sqlite`   | `"double"`         | `1` / `0`    |

All three use the SQL-standard `''` rule to escape single quotes in string literals. This is the same decision documented in the companion [csv-to-sql](https://github.com/sen-ltd/csv-to-sql) tool (#135), and for the same reason: MySQL's `\'` escape depends on `sql_mode` and getting that wrong is an injection hole.

## Determinism

`--seed N` makes every run reproduce bit-for-bit identical SQL. The RNG is a small Park-Miller LCG (see `src/Rng.php`), not `random_bytes`. Don't use UUIDs this tool generates as security tokens — they're statistically fine as foreign keys, which is all seed data needs.

## What it is not

- **Not a migration tool.** Use `phinx`, `liquibase`, or your framework's migrator to create the schema. This tool only produces `INSERT` statements.
- **Not a Faker replacement.** No locale support, no 200+ generators, no provider system. The built-in generator set was picked to cover the 90% use case for demo data — names, emails, numbers, dates, lorem ipsum text, enums, foreign keys.
- **Not a load generator.** For millions-of-rows pgbench-style stress data, generate it directly in SQL with `generate_series`.
- **Not locale-aware.** Names are English (CC0 lists of 50 entries each). If you need Japanese names, fork and swap the `data/` files.
- **Not streaming.** Row context is held in memory for foreign-key lookup, so 100k rows is fine but 10M is not.

## Run tests

```bash
composer install
vendor/bin/phpunit --no-coverage
```

Or inside the Docker image:

```bash
docker run --rm --entrypoint /app/vendor/bin/phpunit db-seed-faker --no-coverage -c /app/phpunit.xml
```

## License

MIT. Name lists in `data/` are CC0 public domain.

<!-- sen-publish:links -->
## Links

- 📝 記事: https://sen.ltd/portfolio/articles/db-seed-faker/
- 📝 dev.to: https://dev.to/sendotltd/seed-data-without-a-dependency-tree-a-tiny-php-cli-instead-of-faker-1k41
<!-- /sen-publish:links -->

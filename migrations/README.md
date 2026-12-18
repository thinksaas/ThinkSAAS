# ThinkSAAS database migrations

Migration files use SQL filenames in version order:

```text
migrations/20261219_0001_add_sample.sql
migrations/20261219_0002_add_index.sql
```

Each file must contain `@up` and `@down` sections:

```sql
-- @up
ALTER TABLE `ts_example`
  ADD COLUMN `example_status` tinyint(1) NOT NULL DEFAULT 0;

-- @down
ALTER TABLE `ts_example`
  DROP COLUMN `example_status`;
```

Rules:

- Never edit an applied migration.
- Add a new migration for every database change.
- Use `{prefix}` or the current `ts_` convention consistently.
- Make migrations reversible whenever possible.
- Upgrade uses transactions when the database engine and statements support them.
- Back up the database before production migration.

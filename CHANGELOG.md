# Changelog

## 7.3.0 - unreleased

### Fixed

- `php artisan migrate` failed on Laravel 11+ because the migration was published without a date prefix. The migration file is now dated and anonymous.
- Rolling back the migration only dropped `cities` and failed on the foreign key; it now drops the three tables.
- Publishing again created a second copy of the migration.
- `paraguay-regions:seed` crashed when run twice and ignored `--refresh`. It now upserts by id (re-running updates the data and keeps your foreign keys), `--refresh` deletes and reseeds (with confirmation in production), and it fails with a clear message when the tables or data files are missing.
- Seeded rows had no `created_at`/`updated_at`.
- On PostgreSQL, the next row created after seeding collided with a seeded id; on SQL Server, seeding failed on explicit ids.
- The default name order broke joins (ambiguous `name`), grouped and distinct queries on PostgreSQL and MySQL. It is now qualified and only added when models are retrieved.
- Data corrections from the INE 2022 lists (Cordillera, Villarrica, Asunción as Distrito Capital, district names, nine missing districts) and 2022 census populations.
- Fernando de la Mora's barrios were a copy of Luque's (neighborhoods 97 to 124); they are replaced by its official barrios. 28 barrio names fixed and 50 missing barrios added.
- Cities 41, 232 and 233 removed (duplicate of 40, and two localities that are not districts).
- `illuminate/console` was not declared as a dependency.

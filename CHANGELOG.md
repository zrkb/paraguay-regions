# Changelog

## 8.0.0 - unreleased

### Breaking

- Requires PHP 8.2+ and Laravel 12.77+ or 13.46+ (the first releases with the December 2026 security fixes). Laravel 8 to 11 stay on 7.x.
- Data: Asunción moved from Central to its own department (id 18, Distrito Capital). Cities 41 (Campo 9, duplicate of 40), 232 (Colonia Paratodo) and 233 (Pozo Colorado) were removed: they are not districts. Neighborhoods 97 to 124 were removed: they were a copy of Luque's barrios filed under Fernando de la Mora.
- Relationship methods have return types (`BelongsTo`, `HasMany`); models that override them must declare them too.
- The default name order is only applied to queries without an order of their own (it is no longer appended to explicit orders).

### Added

- `config/paraguay-regions.php` to change the table names and the models (`--tag=paraguay-regions-config`).
- INE 2022 codes on departments, cities and neighborhoods, the neighborhood `area` (urban, suburban, rural) and search slugs, in a new migration (`add_codes_to_paraguay_regions_tables`).
- `search()` scope: accent and case-insensitive name search.
- `Department::capitalCity()`.
- `CityInDepartment` and `NeighborhoodInCity` validation rules.
- `php artisan paraguay-regions:install`: publishes the config and migrations, runs the migrations and seeds.
- Nine districts missing from the data: Paso Horqueta, Itacuá, San José del Rosario, Cerro Corá, Puerto Adela, Laurel, Campo Aceval, Nueva Asunción and Boquerón.
- 50 official barrios missing from the data (ids 453 to 502), including the 14 real barrios of Fernando de la Mora.
- Test suite and CI (PHP 8.2 to 8.5, Laravel 12 and 13, SQLite, MySQL, MariaDB, PostgreSQL and SQL Server).

### Changed

- Department and district names follow the INE 2022 code lists (51 districts renamed, for example Coronel Oviedo, Villa Curuguaty, Santa Rosa del Mbutuy).
- 28 barrio names fixed from INE and municipal sources (for example Luis Alberto de Herrera, Yaguareté Corá, Los Laureles).
- City populations are the 2022 census results (they were a mix of 2017 to 2020 projections).
- Integer columns are cast to `int`.
- `composer.lock` is no longer committed; tests and CI files are excluded from the package archive.

Plus every fix from 7.3.0.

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

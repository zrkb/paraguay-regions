# Paraguay Regions

Departments, cities (districts) and neighborhoods of Paraguay for Laravel: a migration, Eloquent models and seed data.

Supports Laravel 8.37 to 13.x. Version 8.x (Laravel 12.77+ and 13.46+) adds configurable table names and models.

Department and district names follow the official INE 2022 code lists; city populations come from the 2022 census (INE, final results).

### Installation

```bash
$ composer require zrkb/paraguay-regions
```

### Usage

Publish the migration:

```bash
$ php artisan vendor:publish --tag=paraguay-regions-migrations
```

Optionally publish the seed data to `database/data/json` if you want to edit it (the seeder uses the package copy otherwise):

```bash
$ php artisan vendor:publish --tag=paraguay-regions-data
```

#### Migration

```bash
$ php artisan migrate
```

#### Data Seed

```bash
$ php artisan paraguay-regions:seed
```

Running it again updates the existing rows by id and adds new ones, so your own foreign keys to cities or departments keep working. To delete the existing regions data and seed it again (asks for confirmation in production, skip it with `--force`):

```bash
$ php artisan paraguay-regions:seed --refresh
```

#### Models

```php
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;

$cities = Department::where('name', 'Central')->first()->cities;
$neighborhoods = City::where('name', 'Asunción')->first()->neighborhoods;
```

Retrieved models are ordered by name unless the query sets its own order. Counts, sums, grouped and distinct queries are left untouched. Use `withoutGlobalScope('order_by_name')` for unsorted results.

### Testing

```bash
$ composer test
```

### Upgrading

On Laravel 11+, earlier versions published the migration as `database/migrations/create_paraguay_regions_tables.php`, without a date prefix, and `php artisan migrate` failed on it. Delete that file and publish the migration again.

After upgrading, run `php artisan paraguay-regions:seed` to apply the data corrections listed in [CHANGELOG.md](CHANGELOG.md). It updates rows in place but does not delete the rows removed from the data: cities 41, 232 and 233, and neighborhoods 97 to 124 (Luque's barrios wrongly filed under Fernando de la Mora). Point your own rows to the right ones, then delete them:

```php
Paraguay\Regions\Models\Neighborhood::whereBetween('id', [97, 124])->delete();
Paraguay\Regions\Models\City::whereIn('id', [41, 232, 233])->delete();
```

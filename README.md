# Paraguay Regions

Departments, cities (districts) and neighborhoods of Paraguay for Laravel: a migration, Eloquent models and seed data.

- 18 departments (17 departments plus Asunción, the Distrito Capital), 263 districts and the neighborhoods of the largest cities.
- Department and district names follow the official INE 2022 code lists; city populations come from the 2022 census (INE, final results).
- Official INE codes for departments, districts and barrios, and the urban/suburban/rural area of each barrio.
- Accent-insensitive search, validation rules for dependent selects and an install command.
- Idempotent seeding: run it again after upgrading to apply data fixes without breaking your foreign keys.

## Requirements

| Package | Laravel | PHP |
|---|---|---|
| 8.x | 12.77+, 13.46+ | 8.2+ |
| 7.x | 8.37 to 13.x | 7.3+ |

## Installation

```bash
composer require zrkb/paraguay-regions
php artisan paraguay-regions:install
```

The install command publishes the config and the migrations, then asks to run the migrations and seed the data. Or do it step by step:

Publish the migrations and run them:

```bash
php artisan vendor:publish --tag=paraguay-regions-migrations
php artisan migrate
```

Seed the data:

```bash
php artisan paraguay-regions:seed
```

Running the seed again updates the existing rows by id (names, departments, populations) and adds new ones, so your own foreign keys to cities or departments keep working. To delete everything and seed from scratch, use `--refresh` (it asks for confirmation in production, skip it with `--force`):

```bash
php artisan paraguay-regions:seed --refresh
```

## Configuration

Publish the config file if you need to change the table names (do it before running the migration) or use your own models:

```bash
php artisan vendor:publish --tag=paraguay-regions-config
```

```php
// config/paraguay-regions.php
return [
    'models' => [
        'department' => App\Models\Department::class, // extends Paraguay\Regions\Models\Department
        'city' => Paraguay\Regions\Models\City::class,
        'neighborhood' => Paraguay\Regions\Models\Neighborhood::class,
    ],

    'table_names' => [
        'departments' => 'py_departments',
        'cities' => 'py_cities',
        'neighborhoods' => 'py_neighborhoods',
    ],
];
```

To edit the seed data, publish it to `database/data/json`; the seeder uses the published files when they exist and the package copy otherwise:

```bash
php artisan vendor:publish --tag=paraguay-regions-data
```

## Usage

```php
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;

$cities = Department::where('name', 'Central')->first()->cities;
$neighborhoods = City::where('name', 'Asunción')->first()->neighborhoods;
$options = City::pluck('name', 'id'); // for a select input
```

### INE codes and areas

Every department, district and (most) barrios carry the INE 2022 code: 2 digits for departments, 4 for districts (department + district) and 7 for barrios (district + barrio or locality). Barrios also have an `area`: `urban`, `suburban` or `rural`.

```php
City::where('code', '1101')->first();            // Areguá
Neighborhood::where('area', 'rural')->count();
```

### Search

`search()` matches part of the name, ignoring case and accents:

```php
City::search('asuncion')->get();               // Asunción, Nueva Asunción
Neighborhood::search('nu guazu')->first();       // Ñu Guazú
```

### Capitals

```php
Department::where('name', 'Guairá')->first()->capitalCity(); // City "Villarrica"
```

### Validation

Check that a city belongs to the selected department, or a neighborhood to the selected city:

```php
use Paraguay\Regions\Rules\CityInDepartment;
use Paraguay\Regions\Rules\NeighborhoodInCity;

$request->validate([
    'department_id' => ['required'],
    'city_id' => ['required', new CityInDepartment($request->input('department_id'))],
    'neighborhood_id' => ['nullable', new NeighborhoodInCity($request->input('city_id'))],
]);
```

The messages go through the translator, so you can translate them in `lang/es.json`.

### Ordering

Retrieved models are ordered by name unless the query sets its own order. Counts, sums, grouped and distinct queries are left untouched. To get rows without that order, remove the scope:

```php
City::withoutGlobalScope('order_by_name')->get();
```

## Data sources

- Names and the department of each district: INE, *Códigos Geográficos 2022*.
- Population: INE, *Censo Nacional de Población y Viviendas 2022*, final results.
- Asunción is the Distrito Capital (Constitution, art. 157), not part of Central.

Ids are stable across releases: corrections update rows in place, new districts get new ids, and ids are never reused.

## Testing

```bash
composer test
```

The suite uses in-memory SQLite. Set `DB_CONNECTION` (and `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) to run it against MySQL, MariaDB, PostgreSQL or SQL Server.

## Upgrading

See [UPGRADE.md](UPGRADE.md) and [CHANGELOG.md](CHANGELOG.md).

## License

MIT.

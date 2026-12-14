# Upgrade guide

## From 7.x to 8.0

1. Make sure the application runs PHP 8.2+ and Laravel 12.77+ or 13.46+. Older Laravel versions can stay on `^7.3`.

2. If you published the migration on Laravel 11+ with 7.2 or earlier, you may have `database/migrations/create_paraguay_regions_tables.php` (no date prefix), which `php artisan migrate` cannot run. If your tables already exist, delete that file. Otherwise delete it and publish the migration again.

3. Publish and run the new migration, which adds the INE codes, the search slugs and the neighborhood area (only the migrations missing from your application are published), then update the data in place (ids do not change, so your foreign keys keep working):

   ```bash
   php artisan vendor:publish --tag=paraguay-regions-migrations
   php artisan migrate
   php artisan paraguay-regions:seed
   ```

   - Asunción moves to its own department (id 18, Distrito Capital).
   - 51 districts get their official names and nine missing districts are added (ids 260 to 268).
   - Populations become the 2022 census results.

4. Rows 41 (Campo 9), 232 (Colonia Paratodo) and 233 (Pozo Colorado) are no longer in the data, but the seeder does not delete them from your database. Point any of your rows that reference them to the right district (40 Dr. J. Eulogio Estigarribia, 266 Campo Aceval and 237 Villa Hayes respectively), then delete them:

   ```php
   Paraguay\Regions\Models\City::whereIn('id', [41, 232, 233])->delete();
   ```

   Neighborhoods 97 to 124 were barrios of Luque wrongly filed under Fernando de la Mora; the seeder does not delete them either. Point your rows to the correct barrios (Luque's are ids 69 to 96, Fernando de la Mora's real ones are among ids 453 to 502), then delete them:

   ```php
   Paraguay\Regions\Models\Neighborhood::whereBetween('id', [97, 124])->delete();
   ```

5. If you extend the package models and override `department()`, `cities()`, `neighborhoods()` or `city()`, add the return types (`BelongsTo` / `HasMany`).

6. Queries with their own `orderBy` no longer get `name` appended as a second sort column. Calling `reorder()` with no arguments brings the default name order back; use `withoutGlobalScope('order_by_name')` for unsorted results.

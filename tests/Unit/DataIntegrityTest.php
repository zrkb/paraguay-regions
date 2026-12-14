<?php

namespace Paraguay\Regions\Tests\Unit;

use PHPUnit\Framework\TestCase;

class DataIntegrityTest extends TestCase
{
    /**
     * Expected columns of each dataset, in order (the seeder upserts by the first row's keys).
     *
     * @var array
     */
    const COLUMNS = [
        'departments' => ['id', 'name', 'capital'],
        'cities' => ['id', 'department_id', 'name', 'population'],
        'neighborhoods' => ['id', 'city_id', 'name'],
    ];

    /**
     * Names INE lists twice in the same city: an urban barrio and a rural locality
     * (Hernandarias: San Francisco 002/510, San Miguel), keyed "city_id|name".
     *
     * @var array
     */
    const OFFICIAL_SAME_NAME_NEIGHBORHOODS = ['10|san francisco', '10|san miguel'];

    public function test_datasets_are_lists_of_rows_with_the_expected_columns(): void
    {
        foreach (self::COLUMNS as $name => $columns) {
            $rows = self::load($name);

            $this->assertNotEmpty($rows, $name);
            $this->assertSame(range(0, count($rows) - 1), array_keys($rows), "{$name} must be a JSON array.");

            foreach ($rows as $row) {
                $this->assertSame($columns, array_keys($row), "{$name} #".(isset($row['id']) ? $row['id'] : '?'));
            }
        }
    }

    public function test_ids_are_unique_positive_integers(): void
    {
        foreach (array_keys(self::COLUMNS) as $name) {
            $ids = array_column(self::load($name), 'id');

            foreach ($ids as $id) {
                $this->assertIsInt($id, $name);
                $this->assertGreaterThan(0, $id, $name);
            }

            $this->assertSame(array_values(array_unique($ids)), $ids, "{$name} has duplicated ids.");
        }
    }

    public function test_foreign_keys_point_to_existing_rows(): void
    {
        $departments = array_column(self::load('departments'), 'id');
        $cities = array_column(self::load('cities'), 'id');

        foreach (self::load('cities') as $city) {
            $this->assertContains($city['department_id'], $departments, "City #{$city['id']} {$city['name']}");
        }

        foreach (self::load('neighborhoods') as $neighborhood) {
            $this->assertContains($neighborhood['city_id'], $cities, "Neighborhood #{$neighborhood['id']} {$neighborhood['name']}");
        }
    }

    public function test_names_are_trimmed_and_not_empty(): void
    {
        foreach (array_keys(self::COLUMNS) as $name) {
            foreach (self::load($name) as $row) {
                foreach (array_intersect_key($row, ['name' => 0, 'capital' => 0]) as $column => $value) {
                    $label = "{$name} #{$row['id']} {$column}";

                    $this->assertIsString($value, $label);
                    $this->assertNotSame('', $value, $label);
                    $this->assertSame(trim($value), $value, "{$label} has surrounding spaces.");
                    $this->assertStringNotContainsString('  ', $value, "{$label} has double spaces.");
                }
            }
        }
    }

    public function test_names_are_unique_within_their_parent(): void
    {
        $this->assertNoDuplicates(self::load('departments'), null);
        $this->assertNoDuplicates(self::load('cities'), 'department_id');
        $this->assertNoDuplicates(self::load('neighborhoods'), 'city_id', self::OFFICIAL_SAME_NAME_NEIGHBORHOODS);
    }

    public function test_populations_are_positive_integers_or_null(): void
    {
        foreach (self::load('cities') as $city) {
            if ($city['population'] !== null) {
                $this->assertIsInt($city['population'], $city['name']);
                $this->assertGreaterThan(0, $city['population'], $city['name']);
            }
        }
    }

    public function test_every_department_capital_is_one_of_its_cities(): void
    {
        $cities = [];

        foreach (self::load('cities') as $city) {
            $cities[$city['department_id']][] = $city['name'];
        }

        foreach (self::load('departments') as $department) {
            $this->assertContains(
                $department['capital'],
                isset($cities[$department['id']]) ? $cities[$department['id']] : [],
                "The capital of {$department['name']} is not one of its cities."
            );
        }
    }

    public function test_asuncion_is_the_capital_district_and_not_part_of_central(): void
    {
        $departments = array_column(self::load('departments'), null, 'id');
        $asuncion = array_values(array_filter(self::load('cities'), function (array $city) {
            return $city['name'] === 'Asunción';
        }));

        $this->assertCount(1, $asuncion);

        $department = $departments[$asuncion[0]['department_id']];

        $this->assertNotSame('Central', $department['name']);
        $this->assertSame('Asunción', $department['capital']);
    }

    /**
     * Assert that no two rows share a name (case-insensitive) under the same parent.
     *
     * @param  array  $rows
     * @param  string|null  $parent
     * @param  array  $allowed  Keys allowed to repeat once.
     * @return void
     */
    private function assertNoDuplicates(array $rows, $parent, array $allowed = [])
    {
        $seen = [];

        foreach ($rows as $row) {
            $key = ($parent ? $row[$parent] : '').'|'.mb_strtolower($row['name']);

            if (in_array($key, $allowed, true) && isset($seen[$key])) {
                $allowed = array_diff($allowed, [$key]);

                continue;
            }

            $this->assertArrayNotHasKey($key, $seen, "Duplicated name {$row['name']} (#{$row['id']} and #".(isset($seen[$key]) ? $seen[$key] : '').').');

            $seen[$key] = $row['id'];
        }
    }

    /**
     * Load a dataset.
     *
     * @param  string  $name
     * @return array
     */
    private static function load($name)
    {
        static $cache = [];

        if (! isset($cache[$name])) {
            $cache[$name] = json_decode(
                file_get_contents(__DIR__."/../../database/data/json/{$name}.json"),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        return $cache[$name];
    }
}

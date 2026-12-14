<?php

namespace Paraguay\Regions\Tests\Feature;

use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;
use Paraguay\Regions\Models\Neighborhood;
use Paraguay\Regions\Tests\Fixtures\CustomCity;
use Paraguay\Regions\Tests\Fixtures\CustomDepartment;
use Paraguay\Regions\Tests\TestCase;

class ModelsTest extends TestCase
{
    /**
     * Seed the regions before each test.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRegions();
    }

    public function test_city_and_department_relationships(): void
    {
        $city = City::findOrFail(1);

        $this->assertInstanceOf(Department::class, $city->department);
        $this->assertSame($city->department_id, $city->department->id);
        $this->assertTrue($city->department->cities->contains($city));
    }

    public function test_city_and_neighborhood_relationships(): void
    {
        $neighborhood = Neighborhood::findOrFail(1);

        $this->assertInstanceOf(City::class, $neighborhood->city);
        $this->assertSame($neighborhood->city_id, $neighborhood->city->id);
        $this->assertTrue($neighborhood->city->neighborhoods->contains($neighborhood));
    }

    public function test_relationship_counts_match_the_data(): void
    {
        $expected = array_count_values(array_column(self::dataset('cities'), 'department_id'));

        foreach (Department::withCount('cities')->get() as $department) {
            // pdo_sqlsrv returns aggregates as strings.
            $this->assertSame($expected[$department->id] ?? 0, (int) $department->cities_count, $department->name);
        }
    }

    public function test_every_department_has_its_capital_city(): void
    {
        foreach (Department::all() as $department) {
            $capital = $department->capitalCity();

            $this->assertInstanceOf(City::class, $capital, $department->name);
            $this->assertSame($department->capital, $capital->name);
            $this->assertSame($department->id, $capital->department_id);
        }
    }

    public function test_attributes_are_cast(): void
    {
        $city = City::whereNotNull('population')->firstOrFail();

        $this->assertIsInt($city->department_id);
        $this->assertIsInt($city->population);
        $this->assertIsInt(Neighborhood::firstOrFail()->city_id);
    }

    public function test_relationships_use_the_configured_models(): void
    {
        config([
            'paraguay-regions.models.city' => CustomCity::class,
            'paraguay-regions.models.department' => CustomDepartment::class,
        ]);

        $department = CustomDepartment::findOrFail(City::findOrFail(1)->department_id);

        $this->assertInstanceOf(CustomCity::class, $department->cities->first());
        $this->assertInstanceOf(CustomDepartment::class, CustomCity::findOrFail(1)->department);
        $this->assertInstanceOf(CustomCity::class, Neighborhood::findOrFail(1)->city);
        $this->assertSame('departments', (new CustomDepartment)->getTable());
    }
}

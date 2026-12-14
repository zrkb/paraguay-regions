<?php

namespace Paraguay\Regions\Tests\Feature;

use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;
use Paraguay\Regions\Models\Neighborhood;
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
        $this->assertEquals($city->department_id, $city->department->id);
        $this->assertTrue($city->department->cities->contains($city));
    }

    public function test_city_and_neighborhood_relationships(): void
    {
        $neighborhood = Neighborhood::findOrFail(1);

        $this->assertInstanceOf(City::class, $neighborhood->city);
        $this->assertEquals($neighborhood->city_id, $neighborhood->city->id);
        $this->assertTrue($neighborhood->city->neighborhoods->contains($neighborhood));
    }

    public function test_relationship_counts_match_the_data(): void
    {
        $expected = array_count_values(array_column(self::dataset('cities'), 'department_id'));

        foreach (Department::withCount('cities')->get() as $department) {
            $this->assertEquals(isset($expected[$department->id]) ? $expected[$department->id] : 0, $department->cities_count, $department->name);
        }
    }
}

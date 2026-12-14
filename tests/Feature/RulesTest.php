<?php

namespace Paraguay\Regions\Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Neighborhood;
use Paraguay\Regions\Rules\CityInDepartment;
use Paraguay\Regions\Rules\NeighborhoodInCity;
use Paraguay\Regions\Tests\TestCase;

class RulesTest extends TestCase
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

    public function test_city_in_department(): void
    {
        $city = City::findOrFail(1);
        $other = City::where('department_id', '!=', $city->department_id)->firstOrFail();

        $this->assertTrue($this->passes($city->id, new CityInDepartment($city->department_id)));
        $this->assertTrue($this->passes((string) $city->id, new CityInDepartment((string) $city->department_id)));

        $this->assertFalse($this->passes($other->id, new CityInDepartment($city->department_id)));
        $this->assertFalse($this->passes(999999, new CityInDepartment($city->department_id)));
        $this->assertFalse($this->passes($city->id, new CityInDepartment(null)));
        $this->assertFalse($this->passes([$city->id], new CityInDepartment($city->department_id)));
    }

    public function test_neighborhood_in_city(): void
    {
        $neighborhood = Neighborhood::findOrFail(1);
        $other = Neighborhood::where('city_id', '!=', $neighborhood->city_id)->firstOrFail();

        $this->assertTrue($this->passes($neighborhood->id, new NeighborhoodInCity($neighborhood->city_id)));

        $this->assertFalse($this->passes($other->id, new NeighborhoodInCity($neighborhood->city_id)));
        $this->assertFalse($this->passes($neighborhood->id, new NeighborhoodInCity('')));
    }

    public function test_the_error_message_names_the_attribute(): void
    {
        $validator = Validator::make(['city_id' => 999999], ['city_id' => [new CityInDepartment(1)]]);

        $this->assertSame(
            'The selected city id is not a city of the selected department.',
            $validator->errors()->first('city_id')
        );
    }

    /**
     * Determine whether the value passes the rule.
     *
     * @param  mixed  $value
     * @param  \Illuminate\Contracts\Validation\ValidationRule  $rule
     * @return bool
     */
    protected function passes($value, $rule): bool
    {
        return Validator::make(['value' => $value], ['value' => [$rule]])->passes();
    }
}

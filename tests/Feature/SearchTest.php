<?php

namespace Paraguay\Regions\Tests\Feature;

use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;
use Paraguay\Regions\Models\Neighborhood;
use Paraguay\Regions\Tests\TestCase;

class SearchTest extends TestCase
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

    public function test_search_ignores_case_and_accents(): void
    {
        $this->assertSame(['Asunción', 'Nueva Asunción'], City::search('ASUNCION')->pluck('name')->all());
        $this->assertSame(['Ñeembucú'], Department::search('neembucu')->pluck('name')->all());
        $this->assertContains('Ñu Guazú', Neighborhood::search('ñu guazu')->pluck('name')->all());
    }

    public function test_search_combines_with_other_constraints_and_the_name_order(): void
    {
        $central = Department::where('code', '11')->firstOrFail();

        $names = City::search('san')->where('department_id', $central->id)->pluck('name')->all();

        $this->assertNotEmpty($names);
        $this->assertSame($names, City::search('san')->where('department_id', $central->id)->withoutGlobalScope('order_by_name')->orderBy('name')->pluck('name')->all());
    }

    public function test_saving_a_model_keeps_its_slug_in_sync(): void
    {
        $city = City::create(['department_id' => Department::firstOrFail()->id, 'name' => 'Villa Ñandutí']);

        $this->assertSame('villa-nanduti', $city->slug);

        $city->update(['name' => 'Puerto Ñandutí']);

        $this->assertSame('puerto-nanduti', $city->fresh()->slug);
        $this->assertSame(['Puerto Ñandutí'], City::search('nanduti')->pluck('name')->all());
    }
}

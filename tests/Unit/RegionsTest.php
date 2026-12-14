<?php

namespace Paraguay\Regions\Tests\Unit;

use InvalidArgumentException;
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Regions;
use Paraguay\Regions\Tests\Fixtures\CustomCity;
use Paraguay\Regions\Tests\TestCase;

class RegionsTest extends TestCase
{
    public function test_it_resolves_the_default_models_and_tables(): void
    {
        $this->assertSame(City::class, Regions::model('city'));
        $this->assertSame('cities', Regions::table('cities'));
    }

    public function test_it_resolves_the_configured_models_and_tables(): void
    {
        config([
            'paraguay-regions.models.city' => CustomCity::class,
            'paraguay-regions.table_names.cities' => 'py_cities',
        ]);

        $this->assertSame(CustomCity::class, Regions::model('city'));
        $this->assertSame('py_cities', Regions::table('cities'));
        $this->assertSame('py_cities', (new City)->getTable());
    }

    public function test_it_falls_back_to_the_defaults_when_the_config_is_empty(): void
    {
        config(['paraguay-regions' => []]);

        $this->assertSame(City::class, Regions::model('city'));
        $this->assertSame('cities', Regions::table('cities'));
    }

    public function test_it_rejects_unknown_model_keys(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Regions::model('country');
    }

    public function test_it_rejects_unknown_table_keys(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Regions::table('countries');
    }
}

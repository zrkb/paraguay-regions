<?php

namespace Paraguay\Regions\Tests\Fixtures;

use Paraguay\Regions\Models\City;

class CustomCity extends City
{
    /**
     * Example of behaviour an application could add to the package model.
     *
     * @return bool
     */
    public function isLarge(): bool
    {
        return $this->population > 100000;
    }
}

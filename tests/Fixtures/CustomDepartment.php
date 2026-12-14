<?php

namespace Paraguay\Regions\Tests\Fixtures;

use Paraguay\Regions\Models\Department;

/**
 * A model with a different class name, so Eloquent would guess the wrong foreign key
 * ("custom_department_id") if the package relationships did not set it explicitly.
 */
class CustomDepartment extends Department
{
}

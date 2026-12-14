<?php

namespace Paraguay\Regions\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Paraguay\Regions\Regions;

/**
 * Validate that the value is the id of a city of the given department.
 *
 * 'city_id' => ['required', new CityInDepartment($request->input('department_id'))]
 */
class CityInDepartment implements ValidationRule
{
    /**
     * Create a new rule instance.
     *
     * @param  mixed  $departmentId
     * @return void
     */
    public function __construct(protected mixed $departmentId)
    {
    }

    /**
     * Run the validation rule.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $valid = is_scalar($value) && is_scalar($this->departmentId) && filled($this->departmentId)
            && Regions::model('city')::query()
                ->whereKey($value)
                ->where('department_id', $this->departmentId)
                ->exists();

        if (! $valid) {
            $fail('The selected :attribute is not a city of the selected department.')->translate();
        }
    }
}

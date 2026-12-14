<?php

namespace Paraguay\Regions\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Paraguay\Regions\Regions;

/**
 * Validate that the value is the id of a neighborhood of the given city.
 *
 * 'neighborhood_id' => ['nullable', new NeighborhoodInCity($request->input('city_id'))]
 */
class NeighborhoodInCity implements ValidationRule
{
    /**
     * Create a new rule instance.
     *
     * @param  mixed  $cityId
     * @return void
     */
    public function __construct(protected mixed $cityId)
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
        $valid = is_scalar($value) && is_scalar($this->cityId) && filled($this->cityId)
            && Regions::model('neighborhood')::query()
                ->whereKey($value)
                ->where('city_id', $this->cityId)
                ->exists();

        if (! $valid) {
            $fail('The selected :attribute is not a neighborhood of the selected city.')->translate();
        }
    }
}

<?php

return [

    'models' => [

        /*
         * Eloquent models used by the relationships and the seed command. Extend the
         * package models and set your classes here to add behaviour to them.
         */

        'department' => Paraguay\Regions\Models\Department::class,

        'city' => Paraguay\Regions\Models\City::class,

        'neighborhood' => Paraguay\Regions\Models\Neighborhood::class,
    ],

    'table_names' => [

        /*
         * Tables used by the migration and the models. Change them before running the
         * migration if they clash with your own tables (for example "py_cities").
         */

        'departments' => 'departments',

        'cities' => 'cities',

        'neighborhoods' => 'neighborhoods',
    ],

];

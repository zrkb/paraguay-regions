<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Paraguay\Regions\Regions;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        $departments = Regions::table('departments');
        $cities = Regions::table('cities');

        Schema::create($departments, function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('capital');
            $table->timestamps();
        });

        Schema::create($cities, function (Blueprint $table) use ($departments) {
            $table->id();
            $table->foreignId('department_id')->constrained($departments);
            $table->string('name');
            $table->integer('population')->nullable();
            $table->timestamps();
        });

        Schema::create(Regions::table('neighborhoods'), function (Blueprint $table) use ($cities) {
            $table->id();
            $table->foreignId('city_id')->constrained($cities);
            $table->string('name');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists(Regions::table('neighborhoods'));
        Schema::dropIfExists(Regions::table('cities'));
        Schema::dropIfExists(Regions::table('departments'));
    }
};

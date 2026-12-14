<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Paraguay\Regions\Regions;

return new class extends Migration
{
    /**
     * Add the INE codes, the search slugs and the neighborhood area.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table(Regions::table('departments'), function (Blueprint $table) {
            $table->string('code', 2)->nullable()->index();
            $table->string('slug')->nullable()->index();
        });

        Schema::table(Regions::table('cities'), function (Blueprint $table) {
            $table->string('code', 4)->nullable()->index();
            $table->string('slug')->nullable()->index();
        });

        Schema::table(Regions::table('neighborhoods'), function (Blueprint $table) {
            $table->string('code', 7)->nullable()->index();
            $table->string('slug')->nullable()->index();
            $table->string('area', 10)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        foreach (['departments', 'cities', 'neighborhoods'] as $key) {
            if (! Schema::hasColumn(Regions::table($key), 'code')) {
                continue;
            }

            Schema::table(Regions::table($key), function (Blueprint $table) use ($key) {
                $table->dropIndex(['code']);
                $table->dropIndex(['slug']);
                $table->dropColumn($key === 'neighborhoods' ? ['code', 'slug', 'area'] : ['code', 'slug']);
            });
        }
    }
};

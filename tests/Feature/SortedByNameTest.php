<?php

namespace Paraguay\Regions\Tests\Feature;

use Closure;
use Illuminate\Support\Facades\DB;
use Paraguay\Regions\Models\City;
use Paraguay\Regions\Models\Department;
use Paraguay\Regions\Tests\TestCase;

class SortedByNameTest extends TestCase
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

    public function test_models_are_sorted_by_name_by_default(): void
    {
        $expected = Department::withoutGlobalScope('order_by_name')->orderBy('name')->pluck('name')->all();

        $this->assertSame($expected, Department::all()->pluck('name')->all());
        $this->assertSame($expected, Department::pluck('name')->all());
        $this->assertSame($expected, Department::cursor()->pluck('name')->all());
        $this->assertSame($expected[0], Department::first()->name);
    }

    public function test_relationships_are_sorted_by_name(): void
    {
        $department = Department::findOrFail(City::findOrFail(1)->department_id);

        $expected = $department->cities()->withoutGlobalScope('order_by_name')->orderBy('name')->pluck('name')->all();

        $this->assertSame($expected, $department->cities->pluck('name')->all());
        $this->assertSame($expected, Department::with('cities')->findOrFail($department->id)->cities->pluck('name')->all());
    }

    public function test_an_explicit_order_replaces_the_default_one(): void
    {
        $sql = $this->lastSelect(function () {
            Department::orderByDesc('id')->get();
        });

        $this->assertStringNotContainsString('departments.name', $sql);
    }

    public function test_the_default_order_can_be_removed(): void
    {
        $this->assertStringNotContainsString('order by', $this->lastSelect(function () {
            Department::withoutGlobalScope('order_by_name')->get();
        }));
        $this->assertStringNotContainsString('order by', $this->lastSelect(function () {
            Department::withoutGlobalScopes()->get();
        }));
    }

    public function test_the_order_is_qualified_so_joins_are_not_ambiguous(): void
    {
        $join = function () {
            return City::join('departments', 'departments.id', '=', 'cities.department_id')->get();
        };

        $this->assertCount(count(self::dataset('cities')), $join());
        $this->assertStringContainsString('order by cities.name', $this->lastSelect($join));
    }

    public function test_aggregates_do_not_get_the_order(): void
    {
        $populations = array_filter(array_column(self::dataset('cities'), 'population'));

        $this->assertEquals(count(self::dataset('cities')), City::count());
        $this->assertEquals(array_sum($populations), City::sum('population'));
        $this->assertTrue(City::where('id', 1)->exists());
        $this->assertGreaterThan(0, City::findOrFail(1)->department->cities()->count());
    }

    public function test_grouped_queries_do_not_get_the_order(): void
    {
        $grouped = City::select('department_id')->selectRaw('count(*) as total')->groupBy('department_id')->get();

        $this->assertCount(count(self::dataset('departments')), $grouped);
        $this->assertEquals(count(self::dataset('cities')), $grouped->sum('total'));
    }

    public function test_distinct_queries_do_not_get_the_order(): void
    {
        $this->assertCount(count(self::dataset('departments')), City::distinct()->pluck('department_id'));
        $this->assertCount(count(self::dataset('departments')), City::select('department_id')->distinct()->get());
    }

    public function test_pagination_and_reused_queries_still_count(): void
    {
        $query = City::where('population', '>', 0);

        $page = $query->paginate(10);
        $all = $query->get();

        $this->assertEquals($query->count(), $page->total());
        $this->assertSame($all->take(10)->pluck('id')->all(), $page->pluck('id')->all());
    }

    public function test_with_count_and_where_has_subqueries_work(): void
    {
        $departments = Department::withCount('cities')
            ->whereHas('cities', function ($query) {
                $query->where('population', '>', 100000);
            })
            ->get();

        $this->assertNotEmpty($departments);

        foreach ($departments as $department) {
            $this->assertGreaterThan(0, $department->cities_count);
        }
    }

    /**
     * Run a callback and return the last select statement it ran, without quotes.
     *
     * @param  \Closure  $callback
     * @return string
     */
    protected function lastSelect(Closure $callback)
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $callback();

        $queries = array_column(DB::getQueryLog(), 'query');
        DB::disableQueryLog();

        return strtolower(str_replace(['"', '`', '[', ']'], '', (string) end($queries)));
    }
}

<?php

namespace Tests\Unit;

use App\Enums\VehicleType;
use App\Models\Courier;
use Tests\TestCase;

class CourierModelTest extends TestCase
{
    public function test_courier_has_expected_fillable_attributes_and_casts(): void
    {
        $courier = new Courier;

        $this->assertSame([
            'courier_code',
            'name',
            'email',
            'phone',
            'level',
            'vehicle_type',
            'license_plate',
            'address',
            'is_active',
            'registered_at',
        ], $courier->getFillable());

        $casts = $courier->getCasts();
        $this->assertSame('integer', $casts['level']);
        $this->assertSame(VehicleType::class, $casts['vehicle_type']);
        $this->assertSame('boolean', $casts['is_active']);
        $this->assertSame('datetime', $casts['registered_at']);
    }

    public function test_vehicle_type_enum_contains_expected_values(): void
    {
        $this->assertSame(
            ['motorcycle', 'car', 'van', 'truck'],
            VehicleType::values()
        );
    }

    public function test_search_scope_splits_multiple_keywords_and_ignores_extra_whitespace(): void
    {
        $query = Courier::query()->search('  Budi   AGUNG  ');

        $this->assertSame(['%budi%', '%agung%'], $query->getBindings());
        $this->assertStringContainsString('LOWER(name) LIKE ?', $query->toSql());
    }

    public function test_filter_level_scope_parses_comma_separated_and_ignores_invalid_values(): void
    {
        $query = Courier::query()->filterLevel('2, 3, 99, 0, abc, 2');

        $this->assertSame([2, 3], $query->getBindings());
    }

    public function test_sort_by_scope_falls_back_to_name_asc_for_disallowed_columns(): void
    {
        $query = Courier::query()->sortBy('dropped_column; DROP TABLE couriers;', 'invalid');

        $this->assertStringContainsString('order by "name" asc', strtolower($query->toSql()));
    }
}

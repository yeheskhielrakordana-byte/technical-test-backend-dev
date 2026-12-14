<?php

namespace Database\Seeders;

use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Database\Seeder;

class CourierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Courier::query()->updateOrCreate(
            ['courier_code' => 'KUR-0001'],
            [
                'name' => 'Budiono Hadi Agung',
                'email' => 'budiono.agung@example.com',
                'phone' => '081234567890',
                'level' => 2,
                'vehicle_type' => VehicleType::Motorcycle->value,
                'license_plate' => 'B 1234 ABC',
                'address' => 'Jl. Sudirman No. 10, Jakarta',
                'is_active' => true,
                'registered_at' => now()->subMonths(6),
            ]
        );

        Courier::factory()->count(25)->create();
    }
}

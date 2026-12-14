<?php

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    protected $model = Courier::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'courier_code' => 'KUR-'.strtoupper($this->faker->unique()->bothify('####??')),
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => '08'.$this->faker->unique()->numerify('##########'),
            'level' => $this->faker->numberBetween(Courier::MIN_LEVEL, Courier::MAX_LEVEL),
            'vehicle_type' => $this->faker->randomElement(VehicleType::values()),
            'license_plate' => strtoupper($this->faker->bothify('B #### ???')),
            'address' => $this->faker->address(),
            'is_active' => $this->faker->boolean(90),
            'registered_at' => $this->faker->dateTimeBetween('-2 years', 'now'),
        ];
    }
}

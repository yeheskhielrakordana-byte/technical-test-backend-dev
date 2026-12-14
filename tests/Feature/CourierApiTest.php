<?php

namespace Tests\Feature;

use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_couriers_with_pagination(): void
    {
        Courier::factory()->count(20)->create();

        $response = $this->getJson('/api/couriers?per_page=10&page=1');

        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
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
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links',
                'meta' => ['current_page', 'per_page', 'total'],
            ])
            ->assertJsonPath('meta.total', 20)
            ->assertJsonPath('meta.per_page', 10);
    }

    public function test_index_sorts_by_name_ascending_by_default(): void
    {
        Courier::factory()->create(['name' => 'Zaki Pratama']);
        Courier::factory()->create(['name' => 'Andi Wijaya']);
        Courier::factory()->create(['name' => 'Budi Santoso']);

        $response = $this->getJson('/api/couriers');

        $response->assertOk();

        $names = array_column($response->json('data'), 'name');
        $this->assertSame(['Andi Wijaya', 'Budi Santoso', 'Zaki Pratama'], $names);
    }

    public function test_index_can_override_sort_by_registered_at(): void
    {
        Courier::factory()->create([
            'name' => 'Andi Oldest',
            'registered_at' => now()->subDays(10),
        ]);
        Courier::factory()->create([
            'name' => 'Zaki Newest',
            'registered_at' => now()->subDay(),
        ]);
        Courier::factory()->create([
            'name' => 'Budi Middle',
            'registered_at' => now()->subDays(5),
        ]);

        $descResponse = $this->getJson('/api/couriers?sort_by=registered_at&sort_dir=desc');
        $descResponse->assertOk();
        $this->assertSame(
            ['Zaki Newest', 'Budi Middle', 'Andi Oldest'],
            array_column($descResponse->json('data'), 'name')
        );

        $ascResponse = $this->getJson('/api/couriers?sort_by=registered_at&sort_dir=asc');
        $ascResponse->assertOk();
        $this->assertSame(
            ['Andi Oldest', 'Budi Middle', 'Zaki Newest'],
            array_column($ascResponse->json('data'), 'name')
        );
    }

    public function test_index_can_search_by_partial_multi_word_name(): void
    {
        Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
        Courier::factory()->create(['name' => 'Budi Santoso']);
        Courier::factory()->create(['name' => 'Agung Laksono']);

        $response = $this->getJson('/api/couriers?search=budi+agung');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Budiono Hadi Agung');
    }

    public function test_index_can_filter_by_multiple_levels(): void
    {
        Courier::factory()->create(['level' => 1]);
        Courier::factory()->create(['level' => 2]);
        Courier::factory()->create(['level' => 3]);
        Courier::factory()->create(['level' => 4]);
        Courier::factory()->create(['level' => 5]);

        $response = $this->getJson('/api/couriers?level=2,3');

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        $levels = array_column($response->json('data'), 'level');
        sort($levels);
        $this->assertSame([2, 3], $levels);
    }

    public function test_index_can_combine_search_level_filter_and_sort(): void
    {
        Courier::factory()->create([
            'name' => 'Budiono Hadi Agung',
            'level' => 2,
            'registered_at' => now()->subDays(5),
        ]);
        Courier::factory()->create([
            'name' => 'Budi Agung Pratama',
            'level' => 3,
            'registered_at' => now()->subDay(),
        ]);
        Courier::factory()->create([
            'name' => 'Budi Agung Level 5',
            'level' => 5,
            'registered_at' => now(),
        ]);

        $response = $this->getJson('/api/couriers?search=budi+agung&level=2,3&sort_by=registered_at&sort_dir=desc');

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame(
            ['Budi Agung Pratama', 'Budiono Hadi Agung'],
            array_column($response->json('data'), 'name')
        );
    }

    public function test_can_show_single_courier(): void
    {
        $courier = Courier::factory()->create([
            'name' => 'Budiono Hadi Agung',
            'level' => 3,
        ]);

        $response = $this->getJson("/api/couriers/{$courier->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $courier->id)
            ->assertJsonPath('data.courier_code', $courier->courier_code)
            ->assertJsonPath('data.name', 'Budiono Hadi Agung')
            ->assertJsonPath('data.email', $courier->email)
            ->assertJsonPath('data.phone', $courier->phone)
            ->assertJsonPath('data.level', 3)
            ->assertJsonPath('data.vehicle_type', $courier->vehicle_type->value);
    }

    public function test_show_returns_404_when_courier_not_found(): void
    {
        $response = $this->getJson('/api/couriers/999999');

        $response->assertNotFound();
    }

    public function test_can_create_courier_and_persisted_in_database(): void
    {
        $payload = [
            'courier_code' => 'KUR-9001',
            'name' => 'Siti Rahmawati',
            'email' => 'siti.rahmawati@example.com',
            'phone' => '081298765432',
            'level' => 4,
            'vehicle_type' => VehicleType::Car->value,
            'license_plate' => 'B 5678 DEF',
            'address' => 'Jl. Thamrin No. 20, Jakarta',
            'is_active' => true,
        ];

        $response = $this->postJson('/api/couriers', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.courier_code', 'KUR-9001')
            ->assertJsonPath('data.name', 'Siti Rahmawati')
            ->assertJsonPath('data.level', 4);

        $this->assertDatabaseHas('couriers', [
            'courier_code' => 'KUR-9001',
            'name' => 'Siti Rahmawati',
            'email' => 'siti.rahmawati@example.com',
            'phone' => '081298765432',
            'level' => 4,
            'vehicle_type' => VehicleType::Car->value,
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->postJson('/api/couriers', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'courier_code',
                'name',
                'email',
                'phone',
                'level',
                'vehicle_type',
            ]);
    }

    public function test_store_validates_level_must_be_between_1_and_5(): void
    {
        $basePayload = [
            'courier_code' => 'KUR-7001',
            'name' => 'Test Kurir',
            'email' => 'test.kurir@example.com',
            'phone' => '081234560001',
            'vehicle_type' => VehicleType::Motorcycle->value,
        ];

        $this->postJson('/api/couriers', [...$basePayload, 'level' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level']);

        $this->postJson('/api/couriers', [...$basePayload, 'level' => 6])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level']);
    }

    public function test_store_validates_unique_email_phone_and_courier_code(): void
    {
        $existing = Courier::factory()->create([
            'courier_code' => 'KUR-DUP1',
            'email' => 'dup@example.com',
            'phone' => '081200001111',
        ]);

        $response = $this->postJson('/api/couriers', [
            'courier_code' => $existing->courier_code,
            'name' => 'Duplicate Courier',
            'email' => $existing->email,
            'phone' => $existing->phone,
            'level' => 2,
            'vehicle_type' => VehicleType::Motorcycle->value,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['courier_code', 'email', 'phone']);
    }

    public function test_store_validates_invalid_vehicle_type_and_email_format(): void
    {
        $response = $this->postJson('/api/couriers', [
            'courier_code' => 'KUR-INV1',
            'name' => 'Invalid Vehicle',
            'email' => 'not-an-email',
            'phone' => '081234560099',
            'level' => 2,
            'vehicle_type' => 'helicopter',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'vehicle_type']);
    }

    public function test_can_update_courier_and_persisted_in_database(): void
    {
        $courier = Courier::factory()->create([
            'name' => 'Nama Lama',
            'level' => 1,
        ]);

        $response = $this->putJson("/api/couriers/{$courier->id}", [
            'name' => 'Nama Baru',
            'level' => 5,
            'vehicle_type' => VehicleType::Van->value,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru')
            ->assertJsonPath('data.level', 5)
            ->assertJsonPath('data.vehicle_type', VehicleType::Van->value);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'name' => 'Nama Baru',
            'level' => 5,
            'vehicle_type' => VehicleType::Van->value,
        ]);
    }

    public function test_update_allows_keeping_same_unique_email_and_phone(): void
    {
        $courier = Courier::factory()->create([
            'courier_code' => 'KUR-KEEP1',
            'email' => 'keep@example.com',
            'phone' => '081299998888',
        ]);

        $response = $this->putJson("/api/couriers/{$courier->id}", [
            'courier_code' => 'KUR-KEEP1',
            'name' => 'Updated Name Same Email',
            'email' => 'keep@example.com',
            'phone' => '081299998888',
            'level' => 3,
            'vehicle_type' => VehicleType::Motorcycle->value,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Name Same Email');
    }

    public function test_update_validates_invalid_level(): void
    {
        $courier = Courier::factory()->create();

        $response = $this->putJson("/api/couriers/{$courier->id}", [
            'level' => 9,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['level']);
    }

    public function test_update_returns_404_when_courier_not_found(): void
    {
        $response = $this->putJson('/api/couriers/999999', [
            'name' => 'Ghost Courier',
        ]);

        $response->assertNotFound();
    }

    public function test_can_delete_courier_and_removed_from_database(): void
    {
        $courier = Courier::factory()->create();

        $response = $this->deleteJson("/api/couriers/{$courier->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Courier deleted successfully.');

        $this->assertDatabaseMissing('couriers', [
            'id' => $courier->id,
        ]);
    }

    public function test_delete_returns_404_when_courier_not_found(): void
    {
        $response = $this->deleteJson('/api/couriers/999999');

        $response->assertNotFound();
    }
}

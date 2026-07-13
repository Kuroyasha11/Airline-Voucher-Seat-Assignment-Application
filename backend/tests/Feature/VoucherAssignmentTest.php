<?php

namespace Tests\Feature;

use App\Models\Voucher;
use App\Services\SeatGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_returns_false_when_no_voucher_exists(): void
    {
        $response = $this->postJson('/api/check', [
            'flightNumber' => 'GA102',
            'date' => '2025-07-12',
        ]);

        $response->assertOk()->assertJson(['exists' => false]);
    }

    public function test_check_returns_true_when_voucher_exists(): void
    {
        $this->createVoucher();

        $response = $this->postJson('/api/check', [
            'flightNumber' => 'ID102',
            'date' => '2025-07-12',
        ]);

        $response->assertOk()->assertJson(['exists' => true]);
    }

    public function test_check_fails_validation_when_fields_missing(): void
    {
        $response = $this->postJson('/api/check', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['flightNumber', 'date']);
    }

    public function test_generate_creates_voucher_with_3_unique_seats(): void
    {
        $response = $this->postJson('/api/generate', [
            'name' => 'Sarah',
            'id' => '98123',
            'flightNumber' => 'ID102',
            'date' => '2025-07-12',
            'aircraft' => 'Airbus 320',
        ]);

        $response->assertCreated()->assertJson(['success' => true]);

        $seats = $response->json('seats');
        $this->assertCount(3, $seats);
        $this->assertCount(3, array_unique($seats), 'Seats returned must be unique.');

        $this->assertDatabaseHas('vouchers', [
            'flight_number' => 'ID102',
            'flight_date' => '2025-07-12',
            'aircraft_type' => 'Airbus 320',
        ]);
    }

    public function test_generate_prevents_duplicate_for_same_flight_and_date(): void
    {
        $this->createVoucher();

        $response = $this->postJson('/api/generate', [
            'name' => 'John',
            'id' => '11111',
            'flightNumber' => 'ID102',
            'date' => '2025-07-12',
            'aircraft' => 'Airbus 320',
        ]);

        $response->assertStatus(409)->assertJson(['success' => false]);

        $this->assertDatabaseCount('vouchers', 1);
    }

    public function test_generate_rejects_invalid_aircraft_type(): void
    {
        $response = $this->postJson('/api/generate', [
            'name' => 'Sarah',
            'id' => '98123',
            'flightNumber' => 'ID102',
            'date' => '2025-07-12',
            'aircraft' => 'Cessna 172',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['aircraft']);
    }

    public function test_generate_rejects_missing_fields(): void
    {
        $response = $this->postJson('/api/generate', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'id', 'flightNumber', 'date', 'aircraft']);
    }

    public function test_atr_seat_generator_never_uses_letters_b_or_e(): void
    {
        $service = new SeatGeneratorService();

        for ($i = 0; $i < 50; $i++) {
            $seats = $service->generate('ATR', 3);

            $this->assertCount(3, array_unique($seats));

            foreach ($seats as $seat) {
                $letter = substr($seat, -1);
                $row = (int) substr($seat, 0, -1);

                $this->assertNotContains($letter, ['B', 'E'], "ATR should never generate letter {$letter} (seat: {$seat})");
                $this->assertGreaterThanOrEqual(1, $row);
                $this->assertLessThanOrEqual(18, $row);
            }
        }
    }

    public function test_airbus_and_boeing_seat_generator_use_full_letter_range(): void
    {
        $service = new SeatGeneratorService();

        foreach (['Airbus 320', 'Boeing 737 Max'] as $aircraft) {
            $seats = $service->generate($aircraft, 3);
            $this->assertCount(3, array_unique($seats));

            foreach ($seats as $seat) {
                $letter = substr($seat, -1);
                $row = (int) substr($seat, 0, -1);

                $this->assertContains($letter, ['A', 'B', 'C', 'D', 'E', 'F']);
                $this->assertGreaterThanOrEqual(1, $row);
                $this->assertLessThanOrEqual(32, $row);
            }
        }
    }

    public function test_seat_generator_throws_for_unknown_aircraft(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new SeatGeneratorService())->generate('Cessna 172', 3);
    }

    private function createVoucher(): Voucher
    {
        return Voucher::create([
            'crew_name' => 'Sarah',
            'crew_id' => '98123',
            'flight_number' => 'ID102',
            'flight_date' => '2025-07-12',
            'aircraft_type' => 'Airbus 320',
            'seat1' => '1A',
            'seat2' => '2B',
            'seat3' => '3C',
        ]);
    }
}

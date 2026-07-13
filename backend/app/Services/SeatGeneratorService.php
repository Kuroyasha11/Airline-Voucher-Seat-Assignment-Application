<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

class SeatGeneratorService
{
    private const SEAT_MAPS = [
        'ATR' => [
            'rows' => 18,
            'letters' => ['A', 'C', 'D', 'F'],
        ],
        'Airbus 320' => [
            'rows' => 32,
            'letters' => ['A', 'B', 'C', 'D', 'E', 'F'],
        ],
        'Boeing 737 Max' => [
            'rows' => 32,
            'letters' => ['A', 'B', 'C', 'D', 'E', 'F'],
        ],
    ];

    public function generate(string $aircraftType, int $count = 3): array
    {
        $map = self::SEAT_MAPS[$aircraftType] ?? null;

        if ($map === null) {
            throw new InvalidArgumentException("Unknown aircraft type: {$aircraftType}");
        }

        $allSeats = [];
        for ($row = 1; $row <= $map['rows']; $row++) {
            foreach ($map['letters'] as $letter) {
                $allSeats[] = $row . $letter;
            }
        }

        if (count($allSeats) < $count) {
            throw new RuntimeException('Not enough seats available for this aircraft type.');
        }

        shuffle($allSeats);

        return array_slice($allSeats, 0, $count);
    }

    public function availableAircraftTypes(): array
    {
        return array_keys(self::SEAT_MAPS);
    }
}

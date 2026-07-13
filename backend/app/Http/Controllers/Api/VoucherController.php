<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckVoucherRequest;
use App\Http\Requests\GenerateVoucherRequest;
use App\Http\Resources\VoucherResource;
use App\Models\Voucher;
use App\Services\SeatGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class VoucherController extends Controller
{
    public function __construct(
        private readonly SeatGeneratorService $seatGenerator
    ) {
    }

    public function check(CheckVoucherRequest $request): JsonResponse
    {
        $exists = Voucher::query()
            ->where('flight_number', $request->input('flightNumber'))
            ->where('flight_date', $request->input('date'))
            ->exists();

        return response()->json([
            'exists' => $exists,
        ]);
    }

    public function generate(GenerateVoucherRequest $request): JsonResponse
    {
        $flightNumber = $request->input('flightNumber');
        $date = $request->input('date');

        $alreadyExists = Voucher::query()
            ->where('flight_number', $flightNumber)
            ->where('flight_date', $date)
            ->exists();

        if ($alreadyExists) {
            return $this->duplicateResponse();
        }

        $seats = $this->seatGenerator->generate($request->input('aircraft'), 3);

        try {
            $voucher = Voucher::create([
                'crew_name' => $request->input('name'),
                'crew_id' => $request->input('id'),
                'flight_number' => $flightNumber,
                'flight_date' => $date,
                'aircraft_type' => $request->input('aircraft'),
                'seat1' => $seats[0],
                'seat2' => $seats[1],
                'seat3' => $seats[2],
            ]);
        } catch (QueryException $e) {
            return $this->duplicateResponse();
        }

        return (new VoucherResource($voucher))
            ->response()
            ->setStatusCode(201);
    }

    private function duplicateResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Vouchers have already been generated for this flight and date.',
        ], 409);
    }
}

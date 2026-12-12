<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\AppointmentScheduler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AvailabilityController extends Controller
{
    public function __construct(private AppointmentScheduler $scheduler) {}

    public function slots(Request $request): JsonResponse
    {
        $request->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']]);

        $date = Carbon::createFromFormat('Y-m-d', $request->input('date'))->startOfDay();
        $slots = $this->scheduler->availableSlots($date);

        return response()->json([
            'date' => $date->toDateString(),
            'slots' => $slots,
        ]);
    }

    public function dates(Request $request): JsonResponse
    {
        $daysAhead = (int) $request->input('days', 60);

        return response()->json([
            'dates' => $this->scheduler->availableDates($daysAhead),
        ]);
    }
}

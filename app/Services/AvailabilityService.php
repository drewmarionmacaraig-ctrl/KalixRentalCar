<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Check if a vehicle has at least one free unit for the given date/time window.
     */
    public function isVehicleAvailable(
        Vehicle $vehicle,
        Carbon $pickup,
        Carbon $return,
        ?int $ignoreBookingId = null
    ): bool {
        if ($vehicle->status === 'maintenance') {
            return false;
        }

        return ! $this->findConflictingBooking($vehicle, $pickup, $return, $ignoreBookingId);
    }

    /**
     * Find the first overlapping booking when all units are occupied, if any.
     */
    public function findConflictingBooking(
        Vehicle $vehicle,
        Carbon $pickup,
        Carbon $return,
        ?int $ignoreBookingId = null
    ): ?Booking {
        $overlapping = $this->overlappingBookingsQuery($vehicle, $pickup, $return, $ignoreBookingId)->get();

        $totalUnits = max(1, (int) ($vehicle->units_count ?? 1));

        return $overlapping->count() >= $totalUnits ? $overlapping->first() : null;
    }

    /**
     * Compute live unit availability counts for a single vehicle.
     *
     * @return array{total_units: int, booked_units: int, available_units: int, is_available: bool, status: string, date_filtered: bool}
     */
    public function getAvailabilitySummary(
        Vehicle $vehicle,
        ?Carbon $pickup = null,
        ?Carbon $return = null,
        ?int $ignoreBookingId = null
    ): array {
        $hasValidDates = $pickup !== null && $return !== null && $return->gt($pickup);

        $bookedCount = $hasValidDates
            ? $this->overlappingBookingsQuery($vehicle, $pickup, $return, $ignoreBookingId)->count()
            : $vehicle->bookings()->where('status', 'rented')->count();

        return $this->buildSummary($vehicle, $bookedCount, $hasValidDates);
    }

    /**
     * Parse and validate a date/time window and return live unit availability for API & pages.
     *
     * @return array{valid_dates: bool, total_units: int, booked_units: int, available_units: int, is_available: bool, status: string, date_filtered: bool, error: ?string}
     */
    public function getLiveWindowAvailability(
        Vehicle $vehicle,
        ?string $pickupRaw,
        ?string $returnRaw,
        ?int $ignoreBookingId = null
    ): array {
        $totalUnits = max(1, (int) ($vehicle->units_count ?? 1));
        $pickup = $this->parseDateTime($pickupRaw);
        $return = $this->parseDateTime($returnRaw);

        if (! $pickup || ! $return) {
            return $this->invalidWindowPayload($vehicle, $totalUnits, 'Please select both pickup and return date & time.');
        }

        if ($pickup->lt(now()->startOfDay())) {
            return $this->invalidWindowPayload($vehicle, $totalUnits, 'Pickup date cannot be in the past.');
        }

        if ($return->lte($pickup)) {
            return $this->invalidWindowPayload($vehicle, $totalUnits, 'Return date & time must be after pickup date & time.');
        }

        return $this->getAvailabilitySummary($vehicle, $pickup, $return, $ignoreBookingId) + [
            'valid_dates' => true,
            'error' => null,
        ];
    }

    /**
     * Safely parse a user-supplied date/time string.
     */
    public function parseDateTime(?string $value): ?Carbon
    {
        if (! $value || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Attach live unit availability attributes onto a collection of vehicles in a single grouped query.
     */
    public function attachAvailability(
        Collection $vehicles,
        ?Carbon $pickup = null,
        ?Carbon $return = null
    ): Collection {
        if ($vehicles->isEmpty()) {
            return $vehicles;
        }

        $hasValidDates = $pickup !== null && $return !== null && $return->gt($pickup);
        $vehicleIds = $vehicles->pluck('id')->all();

        $countsQuery = Booking::query()->whereIn('vehicle_id', $vehicleIds);

        if ($hasValidDates) {
            $countsQuery->whereIn('status', Booking::BLOCKING_STATUSES)
                ->where('pickup_datetime', '<', $return)
                ->where('return_datetime', '>', $pickup);
        } else {
            $countsQuery->where('status', 'rented');
        }

        $bookedCounts = $countsQuery
            ->groupBy('vehicle_id')
            ->selectRaw('vehicle_id, COUNT(*) as aggregate')
            ->pluck('aggregate', 'vehicle_id');

        return $vehicles->map(function (Vehicle $vehicle) use ($bookedCounts, $hasValidDates) {
            $summary = $this->buildSummary($vehicle, (int) ($bookedCounts[$vehicle->id] ?? 0), $hasValidDates);

            $vehicle->setAttribute('total_units_count', $summary['total_units']);
            $vehicle->setAttribute('booked_units_count', $summary['booked_units']);
            $vehicle->setAttribute('available_units_count', $summary['available_units']);

            if ($hasValidDates) {
                $vehicle->setAttribute('is_available_for_dates', $summary['is_available']);
            }

            return $vehicle;
        });
    }

    /**
     * Query overlapping blocking bookings for a vehicle in chronological order.
     */
    private function overlappingBookingsQuery(
        Vehicle $vehicle,
        Carbon $pickup,
        Carbon $return,
        ?int $ignoreBookingId = null
    ): Builder {
        return Booking::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->where('pickup_datetime', '<', $return)
            ->where('return_datetime', '>', $pickup)
            ->orderBy('pickup_datetime');
    }

    /**
     * Build a consistent availability summary payload from total fleet units and booked count.
     *
     * @return array{total_units: int, booked_units: int, available_units: int, is_available: bool, status: string, date_filtered: bool}
     */
    private function buildSummary(Vehicle $vehicle, int $bookedCount, bool $hasValidDates): array
    {
        $totalUnits = max(1, (int) ($vehicle->units_count ?? 1));

        if ($vehicle->status === 'maintenance') {
            return [
                'total_units' => $totalUnits,
                'booked_units' => 0,
                'available_units' => 0,
                'is_available' => false,
                'status' => $vehicle->status,
                'date_filtered' => $hasValidDates,
            ];
        }

        if (! $hasValidDates && $vehicle->status === 'rented' && $bookedCount === 0) {
            $bookedCount = $totalUnits;
        }

        $availableUnits = max(0, $totalUnits - $bookedCount);

        return [
            'total_units' => $totalUnits,
            'booked_units' => $bookedCount,
            'available_units' => $availableUnits,
            'is_available' => $availableUnits > 0,
            'status' => $vehicle->status,
            'date_filtered' => $hasValidDates,
        ];
    }

    /**
     * Build a uniform payload for invalid or incomplete date windows.
     *
     * @return array{valid_dates: bool, total_units: int, booked_units: int, available_units: int, is_available: bool, status: string, date_filtered: bool, error: string}
     */
    private function invalidWindowPayload(Vehicle $vehicle, int $totalUnits, string $error): array
    {
        return [
            'valid_dates' => false,
            'total_units' => $totalUnits,
            'booked_units' => 0,
            'available_units' => 0,
            'is_available' => false,
            'status' => $vehicle->status,
            'date_filtered' => false,
            'error' => $error,
        ];
    }
}

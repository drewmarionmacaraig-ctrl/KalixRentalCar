@props(['availability', 'vehicle'])

@php
    $avail = (int) ($availability['available_units'] ?? 0);
    $total = (int) ($availability['total_units'] ?? max(1, (int) ($vehicle->units_count ?? 1)));
    $valid = (bool) ($availability['valid_dates'] ?? true);
    $err = $availability['error'] ?? null;

    if (! $valid) {
        $initialText = $err ?: 'Please select valid pickup and return dates.';
    } elseif ($vehicle->status === 'maintenance') {
        $initialText = "Currently under maintenance (0 of {$total} " . Str::plural('unit', $total) . ' available).';
    } elseif ($avail <= 0) {
        $initialText = "Fully booked for these dates (0 of {$total} " . Str::plural('unit', $total) . ' available).';
    } elseif ($avail === 1) {
        $initialText = $total > 1
            ? "Only 1 of {$total} units available for these dates"
            : '1 of 1 unit available for these dates';
    } else {
        $initialText = "{$avail} of {$total} units available for these dates";
    }
@endphp

<div
    class="rounded-xl border px-3.5 py-2.5 text-xs font-semibold flex items-center gap-2 transition"
    :class="{
        'bg-gray-50 border-gray-200 text-gray-600': checkingAvailability,
        'bg-red-50 border-red-200 text-red-700': !checkingAvailability && (!validDates || vehicleStatus === 'maintenance' || availableUnits <= 0),
        'bg-amber-50 border-amber-200 text-amber-800': !checkingAvailability && validDates && vehicleStatus !== 'maintenance' && availableUnits === 1 && totalUnits > 1,
        'bg-emerald-50 border-emerald-200 text-emerald-700': !checkingAvailability && validDates && vehicleStatus !== 'maintenance' && (availableUnits > 1 || (availableUnits === 1 && totalUnits === 1)),
    }"
>
    <span
        class="w-2 h-2 rounded-full shrink-0"
        :class="{
            'bg-gray-400 animate-pulse': checkingAvailability,
            'bg-red-500': !checkingAvailability && (!validDates || vehicleStatus === 'maintenance' || availableUnits <= 0),
            'bg-amber-500': !checkingAvailability && validDates && vehicleStatus !== 'maintenance' && availableUnits === 1 && totalUnits > 1,
            'bg-emerald-500': !checkingAvailability && validDates && vehicleStatus !== 'maintenance' && (availableUnits > 1 || (availableUnits === 1 && totalUnits === 1)),
        }"
    ></span>
    <span x-text="availabilityMessage()">{{ $initialText }}</span>
</div>

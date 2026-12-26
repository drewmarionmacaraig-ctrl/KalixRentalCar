<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingExtension;
use App\Models\BookingPayment;
use App\Models\Vehicle;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use App\Services\TelegramNotifier;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $query = Booking::with('vehicle')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $s = $request->string('search')->toString();
            $query->where(function ($q) use ($s) {
                $q->where('booking_code', 'like', "%{$s}%")
                    ->orWhere('renter_name', 'like', "%{$s}%")
                    ->orWhere('contact_no', 'like', "%{$s}%");
            });
        }

        return view('admin.bookings.index', [
            'bookings' => $query->paginate(15)->withQueryString(),
        ]);
    }

    public function show(Booking $booking): View
    {
        $booking->load(['vehicle', 'addons', 'payments', 'extensions']);

        return view('admin.bookings.show', [
            'booking' => $booking,
        ]);
    }

    public function approvePayment(
        Booking $booking,
        BookingPayment $payment,
        AvailabilityService $availabilityService,
        TelegramNotifier $telegram
    ): RedirectResponse {
        abort_unless($payment->booking_id === $booking->id, 404);

        if ($payment->status !== 'pending') {
            return back()->withErrors(['payment' => 'Only pending payment proofs can be approved.']);
        }

        if (! in_array($booking->status, ['pending_payment', 'payment_submitted'], true)) {
            return back()->withErrors(['payment' => 'This booking can no longer be confirmed from its current status.']);
        }

        $outcome = DB::transaction(function () use ($booking, $payment, $availabilityService) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $lockedPayment = BookingPayment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== 'pending') {
                return 'not_pending';
            }

            if (! in_array($lockedBooking->status, ['pending_payment', 'payment_submitted'], true)) {
                return 'invalid_booking_status';
            }

            $lockedVehicle = Vehicle::withTrashed()
                ->where('id', $lockedBooking->vehicle_id)
                ->lockForUpdate()
                ->first();

            if (! $lockedVehicle || $lockedVehicle->trashed()) {
                return 'vehicle_removed';
            }

            if (! $availabilityService->isVehicleAvailable(
                $lockedVehicle,
                $lockedBooking->pickup_datetime,
                $lockedBooking->return_datetime,
                $lockedBooking->id
            )) {
                return 'unavailable';
            }

            $lockedPayment->update([
                'status' => 'verified',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $lockedBooking->update(['status' => 'confirmed']);

            return 'approved';
        });

        if ($outcome !== 'approved') {
            $msg = match ($outcome) {
                'vehicle_removed' => 'Cannot confirm this booking because the assigned vehicle was removed.',
                'unavailable' => 'Cannot confirm this booking: all units for this vehicle are already booked or under maintenance for the selected dates.',
                'not_pending' => 'Only pending payment proofs can be approved.',
                default => 'This booking can no longer be confirmed from its current status.',
            };

            return back()->withErrors(['payment' => $msg]);
        }

        $telegram->notifyBookingStatusUpdated($booking->fresh(), 'Payment Verified & Booking Confirmed');

        return back()->with('success', 'Payment verified and booking confirmed.');
    }

    public function rejectPayment(Request $request, Booking $booking, BookingPayment $payment, TelegramNotifier $telegram): RedirectResponse
    {
        abort_unless($payment->booking_id === $booking->id, 404);

        if ($payment->status !== 'pending') {
            return back()->withErrors(['payment' => 'Only pending payment proofs can be rejected.']);
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $payment->update([
            'status' => 'rejected',
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        if (in_array($booking->status, ['pending_payment', 'payment_submitted'], true)) {
            $booking->update(['status' => 'pending_payment']);
        }

        $telegram->notifyBookingStatusUpdated($booking, 'Payment Proof Rejected', 'Reason: ' . $validated['rejection_reason']);

        return back()->with('success', 'Payment proof rejected.');
    }

    public function markRented(Request $request, Booking $booking, TelegramNotifier $telegram): RedirectResponse
    {
        if ($booking->status !== 'confirmed') {
            return back()->withErrors(['status' => 'Only confirmed bookings can be marked as rented.']);
        }

        $checklist = $request->input('checklist', []);

        $booking->update([
            'status' => 'rented',
            'release_checklist' => [
                'exterior' => $checklist['exterior'] ?? 'Good',
                'interior' => $checklist['interior'] ?? 'Clean',
                'tires' => $checklist['tires'] ?? 'Good',
                'lights' => $checklist['lights'] ?? 'Working',
                'fuel' => $checklist['fuel'] ?? 'Full',
                'accessories' => $checklist['accessories'] ?? 'Complete',
            ],
        ]);

        $this->syncVehicleStatus($booking->vehicle);
        $telegram->notifyBookingStatusUpdated($booking, 'Vehicle Released (Marked as Rented)');

        return back()->with('success', 'Vehicle marked as Rented with release checklist saved.');
    }

    public function markCompleted(Request $request, Booking $booking, TelegramNotifier $telegram): RedirectResponse
    {
        if ($booking->status !== 'rented') {
            return back()->withErrors(['status' => 'Only currently rented bookings can be completed.']);
        }

        $checklist = $request->input('checklist', []);

        $booking->update([
            'status' => 'completed',
            'actual_return_datetime' => now(),
            'remaining_balance' => 0,
            'return_checklist' => [
                'exterior' => $checklist['exterior'] ?? 'Good',
                'interior' => $checklist['interior'] ?? 'Clean',
                'tires' => $checklist['tires'] ?? 'Good',
                'lights' => $checklist['lights'] ?? 'Working',
                'fuel' => $checklist['fuel'] ?? 'Full',
                'accessories' => $checklist['accessories'] ?? 'Complete',
            ],
        ]);

        $this->syncVehicleStatus($booking->vehicle);
        $telegram->notifyBookingStatusUpdated($booking, 'Rental Completed & Returned');

        return back()->with('success', 'Rental completed and vehicle is now Available.');
    }

    public function cancel(Booking $booking, TelegramNotifier $telegram): RedirectResponse
    {
        if (in_array($booking->status, ['completed', 'cancelled'], true)) {
            return back()->withErrors(['status' => 'Completed or already cancelled bookings cannot be cancelled.']);
        }

        $booking->update(['status' => 'cancelled']);
        $this->syncVehicleStatus($booking->vehicle);
        $telegram->notifyBookingStatusUpdated($booking, 'Booking Cancelled');

        return back()->with('success', 'Booking cancelled.');
    }

    public function document(Booking $booking, string $type): BinaryFileResponse
    {
        $path = match ($type) {
            'license' => $booking->drivers_license_image_path,
            'government_id' => $booking->government_id_image_path,
            default => null,
        };

        return $this->serveStoredImage($path);
    }

    public function paymentProof(Booking $booking, BookingPayment $payment): BinaryFileResponse
    {
        abort_unless($payment->booking_id === $booking->id, 404);

        return $this->serveStoredImage($payment->proof_image_path);
    }

    /**
     * Serve protected private uploads (with public-disk fallback for legacy pre-fix rows).
     */
    private function serveStoredImage(?string $path): BinaryFileResponse
    {
        abort_unless($path, 404);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return response()->file(Storage::disk($disk)->path($path), [
                    'Cache-Control' => 'private, no-store, max-age=0',
                ]);
            }
        }

        abort(404);
    }

    private function syncVehicleStatus(?\App\Models\Vehicle $vehicle): void
    {
        if (! $vehicle || $vehicle->status === 'maintenance') {
            return;
        }

        $rentedCount = $vehicle->bookings()->where('status', 'rented')->count();
        $totalUnits = max(1, (int) ($vehicle->units_count ?? 1));

        $vehicle->update([
            'status' => $rentedCount >= $totalUnits ? 'rented' : 'available',
        ]);
    }

    public function extendForm(
        Request $request,
        Booking $booking,
        AvailabilityService $availabilityService,
        PricingService $pricingService
    ): View|RedirectResponse {
        if (! in_array($booking->status, ['confirmed', 'rented'], true)) {
            return redirect()->route('admin.bookings.show', $booking)
                ->withErrors(['status' => 'Only confirmed or currently rented bookings can be extended.']);
        }

        $booking->load('vehicle');

        $proposedReturn = $request->filled('new_return_datetime')
            ? Carbon::parse($request->input('new_return_datetime'))
            : $booking->return_datetime->copy()->addDay();

        $ratePerDay = (float) $request->input('rate_per_day', $booking->daily_rate_snapshot);
        $extraDays = $proposedReturn->gt($booking->return_datetime)
            ? $pricingService->calculateDays($booking->return_datetime, $proposedReturn)
            : 0;

        $conflict = $proposedReturn->gt($booking->return_datetime)
            ? $availabilityService->findConflictingBooking(
                $booking->vehicle,
                $booking->return_datetime,
                $proposedReturn,
                $booking->id
            )
            : null;

        return view('admin.bookings.extend', [
            'booking' => $booking,
            'proposedReturn' => $proposedReturn,
            'ratePerDay' => $ratePerDay,
            'extraDays' => $extraDays,
            'addedAmount' => round($extraDays * $ratePerDay, 2),
            'conflict' => $conflict,
        ]);
    }

    public function extendStore(
        Request $request,
        Booking $booking,
        AvailabilityService $availabilityService,
        PricingService $pricingService,
        TelegramNotifier $telegram
    ): RedirectResponse {
        if (! in_array($booking->status, ['confirmed', 'rented'], true)) {
            return redirect()->route('admin.bookings.show', $booking)
                ->withErrors(['status' => 'Only confirmed or currently rented bookings can be extended.']);
        }

        $validated = $request->validate([
            'new_return_datetime' => ['required', 'date', 'after:' . $booking->return_datetime->toDateTimeString()],
            'rate_per_day' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $newReturn = Carbon::parse($validated['new_return_datetime']);
        $extraDays = $pricingService->calculateDays($booking->return_datetime, $newReturn);
        $ratePerDay = (float) $validated['rate_per_day'];
        $addedAmount = round($extraDays * $ratePerDay, 2);

        $conflict = DB::transaction(function () use ($booking, $newReturn, $extraDays, $ratePerDay, $addedAmount, $validated, $availabilityService) {
            $lockedVehicle = Vehicle::withTrashed()->where('id', $booking->vehicle_id)->lockForUpdate()->firstOrFail();

            $conflict = $availabilityService->findConflictingBooking(
                $lockedVehicle,
                $booking->return_datetime,
                $newReturn,
                $booking->id
            );

            if ($conflict) {
                return $conflict;
            }

            BookingExtension::create([
                'booking_id' => $booking->id,
                'previous_return_datetime' => $booking->return_datetime,
                'new_return_datetime' => $newReturn,
                'extra_days' => $extraDays,
                'rate_per_day' => $ratePerDay,
                'total_added_amount' => $addedAmount,
                'notes' => $validated['notes'] ?? null,
                'approved_by' => Auth::id(),
            ]);

            $booking->update([
                'return_datetime' => $newReturn,
                'total_days' => $booking->total_days + $extraDays,
                'base_amount' => (float) $booking->base_amount + $addedAmount,
                'total_amount' => (float) $booking->total_amount + $addedAmount,
                'remaining_balance' => (float) $booking->remaining_balance + $addedAmount,
            ]);

            return null;
        });

        if ($conflict) {
            return redirect()
                ->route('admin.bookings.extend', [
                    'booking' => $booking,
                    'new_return_datetime' => $newReturn->format('Y-m-d\TH:i'),
                    'rate_per_day' => $validated['rate_per_day'],
                ])
                ->withErrors(['conflict' => "Schedule conflict with booking {$conflict->booking_code} ({$conflict->pickup_datetime->format('M d, g:i A')} – {$conflict->return_datetime->format('M d, g:i A')})."]);
        }

        $telegram->notifyBookingStatusUpdated(
            $booking,
            'Rental Extended',
            "+{$extraDays} day(s), new return {$newReturn->format('M d, Y g:i A')} (+₱" . number_format($addedAmount, 2) . ')'
        );

        return redirect()->route('admin.bookings.show', $booking)->with('success', "Rental extended by {$extraDays} day(s) (+₱" . number_format($addedAmount, 2) . ").");
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\BookingPayment;
use App\Models\PaymentMethod;
use App\Models\PaymentSetting;
use App\Models\Vehicle;
use App\Services\AvailabilityService;
use App\Services\ContractPdfService;
use App\Services\PricingService;
use App\Services\TelegramNotifier;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function checkout(
        Request $request,
        Vehicle $vehicle,
        PricingService $pricingService,
        AvailabilityService $availabilityService
    ): View {
        $addons = Addon::active()
            ->forVehicle($vehicle)
            ->orderByDesc('is_mandatory')
            ->orderByDesc('is_delivery_fee')
            ->orderByDesc('is_insurance')
            ->orderBy('name')
            ->get();
        $settings = PaymentSetting::current();
        $paymentMethods = PaymentMethod::enabled()->orderBy('sort_order')->orderBy('id')->get();

        $pickup = $availabilityService->parseDateTime($request->input('pickup_datetime'))
            ?? now()->addDay()->setTime(9, 0);
        $return = $availabilityService->parseDateTime($request->input('return_datetime'))
            ?? now()->addDays(3)->setTime(9, 0);

        if ($return->lte($pickup)) {
            $return = $pickup->copy()->addDay();
        }

        $mandatoryAddonIds = $addons->where('is_mandatory', true)->pluck('id');
        $selectedAddonIds = collect((array) $request->input('addons', []))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->merge($mandatoryAddonIds)
            ->unique()
            ->values();
        $selectedAddons = $addons->whereIn('id', $selectedAddonIds);

        $defaultMethod = $paymentMethods->first()?->code ?? 'credit_card';

        $breakdown = $pricingService->calculateBreakdown(
            $vehicle,
            $pickup,
            $return,
            $selectedAddons,
            'down_payment',
            $defaultMethod,
            $settings
        );

        $availability = $availabilityService->getLiveWindowAvailability(
            $vehicle,
            $pickup->format('Y-m-d\TH:i'),
            $return->format('Y-m-d\TH:i')
        );

        return view('booking.checkout', [
            'vehicle' => $vehicle,
            'addons' => $addons,
            'settings' => $settings,
            'paymentMethods' => $paymentMethods,
            'pickup' => $pickup,
            'return' => $return,
            'selectedAddonIds' => $selectedAddonIds->all(),
            'breakdown' => $breakdown,
            'availability' => $availability,
        ]);
    }

    public function storeCheckout(
        Request $request,
        Vehicle $vehicle,
        AvailabilityService $availabilityService,
        PricingService $pricingService,
        TelegramNotifier $telegram
    ): RedirectResponse {
        $validated = $request->validate([
            'renter_name' => ['required', 'string', 'max:120'],
            'contact_no' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'drivers_license_no' => ['required', 'string', 'max:60'],
            'drivers_license_image' => ['required', 'image', 'max:20480'],
            'government_id_no' => ['required', 'string', 'max:60'],
            'government_id_image' => ['required', 'image', 'max:20480'],
            'primary_driver_name' => ['nullable', 'string', 'max:120'],
            'primary_driver_license' => ['nullable', 'string', 'max:60'],
            'additional_driver_name' => ['nullable', 'string', 'max:120'],
            'additional_driver_license' => ['nullable', 'string', 'max:60'],
            'pickup_datetime' => ['required', 'date', 'after_or_equal:today'],
            'return_datetime' => ['required', 'date', 'after:pickup_datetime'],
            'fulfillment_type' => ['nullable', 'in:pickup,delivery'],
            'pickup_location' => ['required', 'string', 'max:160'],
            'return_location' => ['required', 'string', 'max:160'],
            'route_intended_use' => ['nullable', 'string', 'max:200'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['integer', 'exists:addons,id'],
            'payment_option' => ['required', 'in:down_payment,full'],
            'payment_method' => ['required', 'string', 'max:80'],
        ]);

        $pickup = Carbon::parse($validated['pickup_datetime']);
        $return = Carbon::parse($validated['return_datetime']);

        $activeVehicleAddons = Addon::active()->forVehicle($vehicle)->get();
        $mandatoryAddonIds = $activeVehicleAddons->where('is_mandatory', true)->pluck('id');
        $deliveryFeeAddonIds = $activeVehicleAddons->where('is_delivery_fee', true)->pluck('id');

        $rawAddonIds = collect($validated['addons'] ?? [])->map(fn ($id) => (int) $id);
        $fulfillmentType = $validated['fulfillment_type'] ?? null;
        $isDelivery = $fulfillmentType === 'delivery'
            || ($fulfillmentType === null && $rawAddonIds->intersect($deliveryFeeAddonIds)->isNotEmpty());

        if (! $isDelivery && $fulfillmentType === 'pickup') {
            $validated['pickup_location'] = 'Foton Tagburos, Puerto Princesa';
        }

        $requestedAddonIds = $rawAddonIds
            ->reject(fn ($id) => ! $isDelivery && $deliveryFeeAddonIds->contains($id))
            ->merge($mandatoryAddonIds)
            ->when($isDelivery, fn ($c) => $c->merge($deliveryFeeAddonIds))
            ->unique()
            ->values();

        $selectedAddons = $requestedAddonIds->isNotEmpty()
            ? $activeVehicleAddons->whereIn('id', $requestedAddonIds)->values()
            : collect();

        $settings = PaymentSetting::current();
        $methodAllowed = ($validated['payment_method'] === 'credit_card' && $settings->credit_card_enabled)
            || PaymentMethod::where('code', $validated['payment_method'])->where('is_enabled', true)->exists();

        if (! $methodAllowed) {
            throw ValidationException::withMessages([
                'payment_method' => 'The selected payment method is not currently available.',
            ]);
        }

        $breakdown = $pricingService->calculateBreakdown(
            $vehicle,
            $pickup,
            $return,
            $selectedAddons,
            $validated['payment_option'],
            $validated['payment_method'],
            $settings
        );

        $licenseImagePath = null;
        $govIdImagePath = null;

        try {
            $booking = DB::transaction(function () use ($request, $validated, $vehicle, $pickup, $return, $breakdown, $availabilityService, &$licenseImagePath, &$govIdImagePath) {
                $lockedVehicle = Vehicle::where('id', $vehicle->id)->lockForUpdate()->firstOrFail();

                if (! $availabilityService->isVehicleAvailable($lockedVehicle, $pickup, $return)) {
                    return null;
                }

                $licenseImagePath = $request->file('drivers_license_image')->store('renter-ids', 'local');
                $govIdImagePath = $request->file('government_id_image')->store('renter-ids', 'local');

                $booking = Booking::create([
                'booking_code' => Booking::generateCode(),
                'vehicle_id' => $lockedVehicle->id,
                'renter_name' => $validated['renter_name'],
                'contact_no' => $validated['contact_no'],
                'email' => $validated['email'] ?? null,
                'drivers_license_no' => $validated['drivers_license_no'],
                'drivers_license_image_path' => $licenseImagePath,
                'government_id_no' => $validated['government_id_no'],
                'government_id_image_path' => $govIdImagePath,
                'primary_driver_name' => ! empty($validated['primary_driver_name']) ? $validated['primary_driver_name'] : $validated['renter_name'],
                'primary_driver_license' => ! empty($validated['primary_driver_license']) ? $validated['primary_driver_license'] : $validated['drivers_license_no'],
                'additional_driver_name' => $validated['additional_driver_name'] ?? null,
                'additional_driver_license' => $validated['additional_driver_license'] ?? null,
                'pickup_datetime' => $pickup,
                'return_datetime' => $return,
                'pickup_location' => $validated['pickup_location'],
                'return_location' => $validated['return_location'],
                'route_intended_use' => $validated['route_intended_use'] ?? null,
                'daily_rate_snapshot' => $breakdown['daily_rate'],
                'total_days' => $breakdown['days'],
                'base_amount' => $breakdown['base_amount'],
                'addons_amount' => $breakdown['addons_amount'],
                'processing_fee' => $breakdown['processing_fee'],
                'total_amount' => $breakdown['total_amount'],
                'down_payment_amount' => $breakdown['down_payment_amount'],
                'remaining_balance' => $breakdown['remaining_balance'],
                'payment_option' => $validated['payment_option'],
                'payment_method' => $validated['payment_method'],
                'status' => 'pending_payment',
            ]);

            foreach ($breakdown['addon_lines'] as $line) {
                BookingAddon::create([
                    'booking_id' => $booking->id,
                    'addon_id' => $line['addon']->id,
                    'name_snapshot' => $line['name_snapshot'],
                    'pricing_type_snapshot' => $line['pricing_type_snapshot'],
                    'is_insurance_snapshot' => $line['is_insurance_snapshot'],
                    'unit_price_snapshot' => $line['unit_price_snapshot'],
                    'days' => $line['days'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

                return $booking;
            });
        } catch (\Throwable $e) {
            foreach (array_filter([$licenseImagePath, $govIdImagePath]) as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        if (! $booking) {
            $errorMsg = $vehicle->fresh()?->status === 'maintenance'
                ? 'This vehicle is currently under maintenance. Please choose another vehicle.'
                : 'This vehicle is already booked or unavailable for the selected dates. Please choose different dates or another vehicle.';

            return back()
                ->withInput()
                ->withErrors(['pickup_datetime' => $errorMsg]);
        }

        $telegram->notifyBookingCreated($booking);

        return redirect()->route('booking.contract', $booking);
    }

    public function contract(Booking $booking): View|RedirectResponse
    {
        if ($booking->status !== 'pending_payment') {
            return redirect()->route('booking.confirmation', $booking);
        }

        $booking->load(['vehicle', 'addons']);

        return view('booking.contract', [
            'booking' => $booking,
            'paymentSettings' => PaymentSetting::current(),
        ]);
    }

    public function acceptContract(Request $request, Booking $booking, TelegramNotifier $telegram): RedirectResponse
    {
        if ($booking->status !== 'pending_payment') {
            return redirect()->route('booking.confirmation', $booking)
                ->withErrors(['agree_terms' => 'This rental agreement can no longer be modified.']);
        }

        $validated = $request->validate([
            'agree_terms' => ['accepted'],
            'contract_signature_name' => ['required', 'string', 'min:2', 'max:120'],
        ], [
            'agree_terms.accepted' => 'You must read and accept the Car Rental Agreement before proceeding to payment.',
            'contract_signature_name.required' => 'Please type your full name as your digital signature.',
        ]);

        $booking->update([
            'contract_accepted_at' => now(),
            'contract_signature_name' => $validated['contract_signature_name'],
        ]);

        $telegram->notifyContractSigned($booking);

        return redirect()->route('booking.payment', $booking);
    }

    public function payment(Booking $booking): View|RedirectResponse
    {
        if ($booking->status !== 'pending_payment') {
            return redirect()->route('booking.confirmation', $booking);
        }

        if (! $booking->contract_accepted_at) {
            return redirect()->route('booking.contract', $booking)
                ->withErrors(['agree_terms' => 'Please review and accept the rental agreement first.']);
        }

        $booking->load(['vehicle', 'addons', 'payments']);
        $settings = PaymentSetting::current();
        $paymentMethods = PaymentMethod::enabled()->orderBy('sort_order')->orderBy('id')->get();
        $method = $paymentMethods->firstWhere('code', $booking->payment_method)
            ?? PaymentMethod::where('code', $booking->payment_method)->first();

        return view('booking.payment', [
            'booking' => $booking,
            'settings' => $settings,
            'paymentMethods' => $paymentMethods,
            'method' => $method,
        ]);
    }

    public function submitPayment(
        Request $request,
        Booking $booking,
        AvailabilityService $availabilityService,
        TelegramNotifier $telegram
    ): RedirectResponse {
        if (! $booking->contract_accepted_at) {
            return redirect()->route('booking.contract', $booking)
                ->withErrors(['agree_terms' => 'Please review and accept the rental agreement first.']);
        }

        if ($booking->status !== 'pending_payment') {
            return redirect()->route('booking.confirmation', $booking)
                ->withErrors(['proof_image' => 'This booking is no longer awaiting payment proof submission.']);
        }

        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'max:80'],
            'sender_method' => ['nullable', 'string', 'max:120'],
            'sender_name' => ['nullable', 'string', 'max:120'],
            'reference_number' => ['required', 'string', 'max:100'],
            'proof_image' => ['required', 'image', 'max:20480'],
        ]);

        $settings = PaymentSetting::current();
        $chosenMethod = ! empty($validated['payment_method'])
            ? $validated['payment_method']
            : $booking->payment_method;

        $methodAllowed = ($chosenMethod === 'credit_card' && $settings->credit_card_enabled)
            || PaymentMethod::where('code', $chosenMethod)->where('is_enabled', true)->exists();

        if (! $methodAllowed) {
            throw ValidationException::withMessages([
                'payment_method' => 'The selected payment method is not currently available.',
            ]);
        }

        $proofPath = null;

        try {
            $result = DB::transaction(function () use ($request, $validated, $booking, $chosenMethod, $settings, $availabilityService, &$proofPath) {
                $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

                if ($lockedBooking->status !== 'pending_payment') {
                    return 'invalid_status';
                }

                $lockedVehicle = Vehicle::withTrashed()
                    ->where('id', $lockedBooking->vehicle_id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedVehicle || $lockedVehicle->trashed() || ! $availabilityService->isVehicleAvailable(
                    $lockedVehicle,
                    $lockedBooking->pickup_datetime,
                    $lockedBooking->return_datetime,
                    $lockedBooking->id
                )) {
                    return 'unavailable';
                }

                $bookingUpdates = ['status' => 'payment_submitted'];
                $amountDueNow = $lockedBooking->amount_due_now;

                if ($chosenMethod !== $lockedBooking->payment_method) {
                    $subtotalBeforeFee = round((float) $lockedBooking->base_amount + (float) $lockedBooking->addons_amount, 2);
                    $processingFee = ($chosenMethod === 'credit_card' && $settings->credit_card_enabled)
                        ? round($subtotalBeforeFee * ((float) $settings->credit_card_fee_percentage / 100), 2)
                        : 0.0;
                    $totalAmount = round($subtotalBeforeFee + $processingFee, 2);
                    $downPaymentAmount = $lockedBooking->payment_option === 'full'
                        ? $totalAmount
                        : $settings->computeDownPayment($totalAmount);
                    $remainingBalance = round(max(0, $totalAmount - $downPaymentAmount), 2);
                    $amountDueNow = $lockedBooking->payment_option === 'full' ? $totalAmount : $downPaymentAmount;

                    $bookingUpdates = array_merge($bookingUpdates, [
                        'payment_method' => $chosenMethod,
                        'processing_fee' => $processingFee,
                        'total_amount' => $totalAmount,
                        'down_payment_amount' => $downPaymentAmount,
                        'remaining_balance' => $remainingBalance,
                    ]);
                }

                $proofPath = $request->file('proof_image')->store('payment-proofs', 'local');

                $payment = BookingPayment::create([
                    'booking_id' => $lockedBooking->id,
                    'payment_type' => $lockedBooking->payment_option === 'full' ? 'full' : 'down_payment',
                    'payment_method' => $chosenMethod,
                    'sender_method' => ! empty($validated['sender_method']) ? trim($validated['sender_method']) : null,
                    'sender_name' => ! empty($validated['sender_name']) ? trim($validated['sender_name']) : null,
                    'amount' => $amountDueNow,
                    'reference_number' => $validated['reference_number'],
                    'proof_image_path' => $proofPath,
                    'status' => 'pending',
                ]);

                $lockedBooking->update($bookingUpdates);

                return $payment;
            });
        } catch (\Throwable $e) {
            if ($proofPath) {
                Storage::disk('local')->delete($proofPath);
            }
            throw $e;
        }

        if ($result === 'invalid_status') {
            return redirect()->route('booking.confirmation', $booking)
                ->withErrors(['proof_image' => 'This booking is no longer awaiting payment proof submission.']);
        }

        if ($result === 'unavailable') {
            return back()
                ->withInput()
                ->withErrors([
                    'proof_image' => 'All units for this vehicle are already booked for your selected dates. Please choose different dates or another vehicle.',
                ]);
        }

        $telegram->notifyPaymentSubmitted($booking->fresh(), $result);

        return redirect()
            ->route('booking.confirmation', $booking)
            ->with('auto_download_contract', true);
    }

    public function confirmation(Booking $booking): View
    {
        $booking->load(['vehicle', 'addons', 'payments']);

        return view('booking.confirmation', [
            'booking' => $booking,
        ]);
    }

    public function downloadContract(Booking $booking, ContractPdfService $pdfService): Response
    {
        return $pdfService->download($booking);
    }
}

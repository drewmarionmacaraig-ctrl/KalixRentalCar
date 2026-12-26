<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\PaymentSetting;
use App\Models\Vehicle;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request, AvailabilityService $availabilityService): View
    {
        $query = Vehicle::query()->orderBy('daily_rate');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('transmission')) {
            $query->where('transmission', $request->string('transmission')->toString());
        }

        if ($request->filled('seats')) {
            $query->where('seats', '>=', (int) $request->input('seats'));
        }

        if ($request->filled('fuel_type')) {
            $query->where('fuel_type', $request->string('fuel_type')->toString());
        }

        if ($request->filled('max_price')) {
            $query->where('daily_rate', '<=', (float) $request->input('max_price'));
        }

        $vehicles = $query->get();

        $pickup = $availabilityService->parseDateTime($request->input('pickup_datetime'));
        $return = $availabilityService->parseDateTime($request->input('return_datetime'));

        $vehicles = $availabilityService->attachAvailability($vehicles, $pickup, $return);

        if ($pickup && $return && $return->gt($pickup) && $request->boolean('available_only')) {
            $vehicles = $vehicles->filter(fn (Vehicle $v) => (bool) $v->getAttribute('is_available_for_dates'));
        }

        $categories = Vehicle::query()->distinct()->orderBy('category')->pluck('category');
        $fuelTypes = Vehicle::query()->distinct()->orderBy('fuel_type')->pluck('fuel_type');

        return view('catalog.index', [
            'vehicles' => $vehicles,
            'categories' => $categories,
            'fuelTypes' => $fuelTypes,
            'pickup' => $pickup,
            'return' => $return,
        ]);
    }

    public function show(Request $request, Vehicle $vehicle, AvailabilityService $availabilityService): View
    {
        $vehicle->load('images');
        $addons = Addon::active()
            ->forVehicle($vehicle)
            ->orderByDesc('is_mandatory')
            ->orderByDesc('is_delivery_fee')
            ->orderByDesc('is_insurance')
            ->orderBy('name')
            ->get();
        $paymentSettings = PaymentSetting::current();

        $prefillPickup = $request->input('pickup_datetime') ?: now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i');
        $prefillReturn = $request->input('return_datetime') ?: now()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i');
        $availability = $availabilityService->getLiveWindowAvailability($vehicle, $prefillPickup, $prefillReturn);

        return view('catalog.show', [
            'vehicle' => $vehicle,
            'addons' => $addons,
            'paymentSettings' => $paymentSettings,
            'prefillPickup' => $prefillPickup,
            'prefillReturn' => $prefillReturn,
            'availability' => $availability,
        ]);
    }

    /**
     * Return live unit availability JSON for a vehicle and date/time window.
     */
    public function availability(Request $request, Vehicle $vehicle, AvailabilityService $availabilityService): JsonResponse
    {
        return response()->json($availabilityService->getLiveWindowAvailability(
            $vehicle,
            $request->input('pickup_datetime'),
            $request->input('return_datetime')
        ));
    }
}

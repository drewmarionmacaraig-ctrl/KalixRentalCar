<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\SiteSetting;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalVehicles = (int) Vehicle::sum('units_count');
        $rentedVehicles = Booking::where('status', 'rented')->count();
        $rentedOnActiveVehicles = Booking::where('status', 'rented')
            ->whereHas('vehicle', fn ($q) => $q->where('status', '!=', 'maintenance'))
            ->count();
        $maintenanceVehicles = (int) Vehicle::where('status', 'maintenance')->sum('units_count');
        $availableVehicles = max(0, $totalVehicles - $rentedOnActiveVehicles - $maintenanceVehicles);

        $activeBookingsCount = Booking::whereIn('status', ['confirmed', 'rented'])->count();
        $pendingReviewCount = Booking::where('status', 'payment_submitted')->count();
        $newInquiriesCount = Inquiry::where('status', 'new')->count();

        $totalRevenue = Booking::whereIn('status', ['confirmed', 'rented', 'completed'])->sum('total_amount');

        $recentBookings = Booking::with('vehicle')
            ->latest()
            ->take(6)
            ->get();

        return view('admin.dashboard', [
            'totalVehicles' => $totalVehicles,
            'rentedVehicles' => $rentedVehicles,
            'availableVehicles' => $availableVehicles,
            'maintenanceVehicles' => $maintenanceVehicles,
            'activeBookingsCount' => $activeBookingsCount,
            'pendingReviewCount' => $pendingReviewCount,
            'newInquiriesCount' => $newInquiriesCount,
            'totalRevenue' => $totalRevenue,
            'recentBookings' => $recentBookings,
            'siteSettings' => SiteSetting::current(),
            'usesDefaultPassword' => Auth::user() && Hash::check('password', Auth::user()->password),
        ]);
    }
}

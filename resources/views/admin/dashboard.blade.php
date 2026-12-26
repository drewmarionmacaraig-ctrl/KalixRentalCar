@extends('layouts.admin')

@section('header', 'Dashboard')

@section('actions')
    <a href="{{ route('admin.vehicles.create') }}" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition">
        + Add vehicle
    </a>
@endsection

@section('content')
    @if(!empty($usesDefaultPassword))
        <div class="mb-6 rounded-2xl bg-amber-50 border border-amber-300 px-5 py-4 flex flex-wrap items-center justify-between gap-3 text-xs text-amber-900">
            <div>
                <strong class="font-bold text-amber-950">Security Notice:</strong>
                You are still using the default seeded password (<code class="bg-amber-100 px-1 rounded">password</code>). Update it before going live.
            </div>
            <a href="{{ route('admin.account.edit') }}" class="px-3.5 py-1.5 rounded-lg bg-amber-900 hover:bg-amber-950 text-white font-semibold transition">
                Change Password &rarr;
            </a>
        </div>
    @endif

    {{-- Website Maintenance Break Switch Card --}}
    @php $isMaintenance = (bool) ($siteSettings->maintenance_mode ?? false); @endphp
    <div x-data="{ showCustomize: false }"
         class="mb-6 rounded-2xl border {{ $isMaintenance ? 'border-red-300 bg-red-50/70' : 'border-gray-200 bg-white' }} p-5 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <span class="mt-1 w-3 h-3 rounded-full shrink-0 {{ $isMaintenance ? 'bg-red-600 animate-pulse' : 'bg-emerald-500' }}"></span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-black text-gray-950">Website Maintenance Break</h2>
                        @if($isMaintenance)
                            <span class="px-2.5 py-0.5 rounded-full bg-red-600 text-white text-[10px] font-bold uppercase tracking-wider">
                                Offline &bull; Maintenance ON
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wider">
                                Online &bull; Website Live
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-gray-600 mt-0.5">
                        @if($isMaintenance)
                            Public visitors currently see the Maintenance Break screen. Your Admin Portal remains accessible.
                        @else
                            Your website is live and accepting online reservations. Flip the switch anytime to temporarily pause public access.
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button"
                        @click="showCustomize = !showCustomize"
                        class="px-3 py-2 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold cursor-pointer transition">
                    <span x-text="showCustomize ? 'Hide Message Settings' : 'Edit Message'">Edit Message</span>
                </button>

                @if($isMaintenance)
                    <a href="{{ url('/?preview=0') }}" target="_blank" class="px-3 py-2 rounded-xl border border-red-200 bg-white hover:bg-red-50 text-red-700 text-xs font-semibold transition">
                        View Maintenance Page
                    </a>
                @endif

                <form action="{{ route('admin.site-settings.maintenance') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="maintenance_mode" value="{{ $isMaintenance ? '0' : '1' }}">
                    <input type="hidden" name="maintenance_title" value="{{ $siteSettings->maintenance_title }}">
                    <input type="hidden" name="maintenance_message" value="{{ $siteSettings->maintenance_message }}">
                    <input type="hidden" name="maintenance_eta" value="{{ $siteSettings->maintenance_eta }}">
                    <button type="submit"
                            class="inline-flex items-center gap-2.5 px-4 py-2 rounded-xl text-xs font-bold shadow-xs cursor-pointer transition {{ $isMaintenance ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-gray-950 hover:bg-red-600 text-white' }}">
                        <span class="relative inline-flex h-4 w-7 items-center rounded-full transition {{ $isMaintenance ? 'bg-white/30' : 'bg-white/25' }}">
                            <span class="inline-block h-3 w-3 transform rounded-full bg-white transition {{ $isMaintenance ? 'translate-x-3.5' : 'translate-x-0.5' }}"></span>
                        </span>
                        <span>{{ $isMaintenance ? 'Turn OFF (Go Live)' : 'Turn ON Maintenance Break' }}</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Customizable Maintenance Notice --}}
        <form x-show="showCustomize"
              x-cloak
              action="{{ route('admin.site-settings.maintenance') }}"
              method="POST"
              class="pt-4 border-t border-gray-200/80 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            @csrf
            @method('PUT')
            <input type="hidden" name="maintenance_mode" value="{{ $isMaintenance ? '1' : '0' }}">

            <div>
                <label class="block font-semibold text-gray-700 mb-1">Headline</label>
                <input type="text" name="maintenance_title" value="{{ old('maintenance_title', $siteSettings->maintenance_title) }}" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-red-600 focus:ring-red-600">
            </div>
            <div>
                <label class="block font-semibold text-gray-700 mb-1">Expected Return Note (Optional)</label>
                <input type="text" name="maintenance_eta" value="{{ old('maintenance_eta', $siteSettings->maintenance_eta) }}" placeholder="e.g. Back online today at 5:00 PM" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-red-600 focus:ring-red-600">
            </div>
            <div class="sm:col-span-2">
                <label class="block font-semibold text-gray-700 mb-1">Public Message</label>
                <textarea name="maintenance_message" rows="2" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs focus:border-red-600 focus:ring-red-600">{{ old('maintenance_message', $siteSettings->maintenance_message) }}</textarea>
            </div>
            <div class="sm:col-span-2 flex justify-end">
                <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white font-semibold cursor-pointer">
                    Save Maintenance Message
                </button>
            </div>
        </form>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
            <div class="text-xs font-semibold text-gray-500">Fleet on Rent</div>
            <div class="text-3xl font-black text-gray-950 mt-2">{{ $rentedVehicles }} of {{ $totalVehicles }}</div>
            <div class="text-xs text-gray-500 mt-1">{{ $availableVehicles }} available now</div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
            <div class="text-xs font-semibold text-gray-500">Active Bookings</div>
            <div class="text-3xl font-black text-gray-950 mt-2">{{ $activeBookingsCount }}</div>
            <div class="text-xs text-gray-500 mt-1">Confirmed or currently rented</div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
            <div class="text-xs font-semibold text-gray-500">Pending Payment Review</div>
            <div class="text-3xl font-black text-amber-600 mt-2">{{ $pendingReviewCount }}</div>
            <div class="text-xs text-gray-500 mt-1">{{ $newInquiriesCount }} new inquiries</div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
            <div class="text-xs font-semibold text-gray-500">Total Revenue</div>
            <div class="text-3xl font-black text-gray-950 mt-2">₱{{ number_format((float) $totalRevenue, 0) }}</div>
            <div class="text-xs text-gray-500 mt-1">Confirmed &amp; completed</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Recent Reservations --}}
        <div class="lg:col-span-8 bg-white rounded-2xl border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="font-bold text-gray-950 text-sm">Recent reservations</h2>
                <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-red-600 hover:underline">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#F8F9FA] text-xs font-semibold text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-5 py-3">Booking</th>
                            <th class="px-5 py-3">Renter</th>
                            <th class="px-5 py-3">Vehicle</th>
                            <th class="px-5 py-3">Dates</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse($recentBookings as $b)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3 font-bold text-gray-950">{{ $b->booking_code }}</td>
                                <td class="px-5 py-3">{{ $b->renter_name }}</td>
                                <td class="px-5 py-3">{{ $b->vehicle?->name }}</td>
                                <td class="px-5 py-3 text-gray-500">{{ $b->pickup_datetime->format('M d') }} – {{ $b->return_datetime->format('M d') }}</td>
                                <td class="px-5 py-3"><x-status-badge :status="$b->status" /></td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.bookings.show', $b) }}" class="font-semibold text-red-600 hover:underline">Review</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-gray-400">No bookings yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Fleet Status --}}
        <div class="lg:col-span-4 bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
            <h2 class="font-bold text-gray-950 text-sm">Fleet status</h2>
            <div class="space-y-3 text-sm">
                <div class="flex items-center justify-between p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                    <span class="font-semibold text-emerald-800">Available</span>
                    <span class="font-black text-emerald-900">{{ $availableVehicles }}</span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-xl bg-blue-50 border border-blue-200">
                    <span class="font-semibold text-blue-800">Rented</span>
                    <span class="font-black text-blue-900">{{ $rentedVehicles }}</span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-xl bg-red-50 border border-red-200">
                    <span class="font-semibold text-red-800">Maintenance</span>
                    <span class="font-black text-red-900">{{ $maintenanceVehicles }}</span>
                </div>
            </div>
        </div>
    </div>
@endsection

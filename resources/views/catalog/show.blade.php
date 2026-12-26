@extends('layouts.app')

@section('title', $vehicle->name . ' Rental in Palawan — Kalix Car Rental Puerto Princesa')
@section('meta_description', "Rent {$vehicle->name} ({$vehicle->category}, {$vehicle->fuel_type}) for ₱" . number_format((float) $vehicle->daily_rate, 0) . '/day in Puerto Princesa, Palawan with live unit availability.')
@section('meta_keywords', "{$vehicle->name}, rent {$vehicle->name} Palawan, {$vehicle->category} rental Puerto Princesa, Palawan car rental, Kalix Car Rental")
@section('meta_image', $vehicle->image_url)
@section('meta_image_alt', "{$vehicle->name} — {$vehicle->category} for rent in Puerto Princesa, Palawan")
@section('og_type', 'product')

@php
    $vehicleSchemas = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Vehicles', 'item' => route('catalog.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $vehicle->category, 'item' => route('catalog.index', ['category' => $vehicle->category])],
                ['@type' => 'ListItem', 'position' => 4, 'name' => $vehicle->name, 'item' => route('catalog.show', $vehicle)],
            ],
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $vehicle->name . ' Rental — Puerto Princesa, Palawan',
            'image' => collect([$vehicle->image_url])->merge($vehicle->images->pluck('url'))->unique()->values()->all(),
            'description' => $vehicle->description ?: "Clean and reliable {$vehicle->name} ({$vehicle->category}, {$vehicle->fuel_type}) available for self-drive or with-driver rental in Puerto Princesa and Palawan.",
            'category' => $vehicle->category,
            'brand' => [
                '@type' => 'Brand',
                'name' => 'Kalix Car Rental Palawan',
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => route('catalog.show', $vehicle),
                'priceCurrency' => 'PHP',
                'price' => number_format((float) $vehicle->daily_rate, 2, '.', ''),
                'availability' => $vehicle->status === 'maintenance' || ($availability['available_units'] ?? 0) <= 0
                    ? 'https://schema.org/OutOfStock'
                    : 'https://schema.org/InStock',
                'areaServed' => 'Puerto Princesa & Palawan, Philippines',
            ],
        ],
    ];
@endphp

@push('structured_data')
    @foreach($vehicleSchemas as $schema)
        <x-json-ld :schema="$schema" />
    @endforeach
@endpush

@section('content')
    @php
        $gallery = collect([$vehicle->image_url])->merge($vehicle->images->pluck('url'))->unique()->values();
    @endphp

    <div class="bg-[#F8F9FA] py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="text-xs text-gray-500 mb-6 flex items-center gap-2">
                <a href="{{ route('home') }}" class="hover:text-gray-900">Home</a>
                <span>/</span>
                <a href="{{ route('catalog.index') }}" class="hover:text-gray-900">Vehicles</a>
                <span>/</span>
                <span class="text-gray-900 font-semibold">{{ $vehicle->name }}</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                {{-- Left Column: Gallery, Specs, Before you rent --}}
                <div class="lg:col-span-7 space-y-6">
                    <div x-data="{ activeImage: '{{ $gallery->first() }}' }" class="bg-white rounded-2xl border border-gray-200 overflow-hidden p-4 space-y-3">
                        <div class="relative aspect-[16/10] bg-gray-100 rounded-xl overflow-hidden">
                            <img :src="activeImage" alt="{{ $vehicle->name }} ({{ $vehicle->category }}) for rent in Puerto Princesa, Palawan" class="w-full h-full object-cover">
                            <div class="absolute top-3 left-3">
                                <x-status-badge :status="$vehicle->status" />
                            </div>
                        </div>

                        @if($gallery->count() > 1)
                            <div class="grid grid-cols-5 gap-2">
                                @foreach($gallery as $img)
                                    <button type="button" @click="activeImage = '{{ $img }}'" class="aspect-[16/10] rounded-lg overflow-hidden border-2 transition cursor-pointer" :class="activeImage === '{{ $img }}' ? 'border-red-600' : 'border-transparent opacity-75 hover:opacity-100'">
                                        <img src="{{ $img }}" alt="" class="w-full h-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-6">
                        <div>
                            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-red-600">
                                <span>{{ $vehicle->category }}</span>
                                @if($vehicle->year) &bull; <span>{{ $vehicle->year }}</span>@endif
                            </div>
                            <h1 class="text-3xl font-black text-gray-950 mt-1">{{ $vehicle->name }}</h1>
                            <p class="text-sm text-gray-600 mt-3 leading-relaxed">{{ $vehicle->description }}</p>
                        </div>

                        <div>
                            <h2 class="text-sm font-bold text-gray-950 mb-3">Specifications</h2>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                @foreach([
                                    ['Model', $vehicle->year ?: 'N/A'],
                                    ['Class', $vehicle->category],
                                    ['Fuel', $vehicle->fuel_type],
                                ] as [$label, $val])
                                    <div class="bg-[#F8F9FA] rounded-xl border border-gray-200 p-3">
                                        <div class="text-[11px] font-medium text-gray-500">{{ $label }}</div>
                                        <div class="text-sm font-bold text-gray-950 mt-0.5">{{ $val }}</div>
                                    </div>
                                @endforeach

                                <div x-data="{
                                        avail: {{ (int) ($availability['available_units'] ?? 0) }},
                                        total: {{ (int) ($availability['total_units'] ?? max(1, (int) ($vehicle->units_count ?? 1))) }},
                                        status: '{{ $vehicle->status }}'
                                     }"
                                     @availability-updated.window="avail = Number($event.detail.available_units ?? 0); total = Number($event.detail.total_units ?? total); status = $event.detail.status || status;"
                                     class="bg-[#F8F9FA] rounded-xl border border-gray-200 p-3">
                                    <div class="text-[11px] font-medium text-gray-500">Available Units</div>
                                    <div class="text-sm font-bold mt-0.5"
                                         :class="avail <= 0 || status === 'maintenance' ? 'text-red-600' : 'text-gray-950'"
                                         x-text="avail + ' of ' + total + ' ' + (total === 1 ? 'unit' : 'units')">
                                        {{ (int) ($availability['available_units'] ?? 0) }} of {{ (int) ($availability['total_units'] ?? max(1, (int) ($vehicle->units_count ?? 1))) }} {{ Str::plural('unit', (int) ($availability['total_units'] ?? 1)) }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-gray-100">
                            <h2 class="text-sm font-bold text-gray-950 mb-3">Before you rent</h2>
                            <ul class="space-y-2 text-sm text-gray-600">
                                <li class="flex items-start gap-2"><span class="text-red-600 font-bold">&bull;</span> Valid Driver's License &amp; Government ID required upon checkout and vehicle release.</li>
                                <li class="flex items-start gap-2"><span class="text-red-600 font-bold">&bull;</span> Down payment is non-refundable once reservation is confirmed; remaining balance is due on or before pickup.</li>
                                <li class="flex items-start gap-2"><span class="text-red-600 font-bold">&bull;</span> Vehicle must be returned at the agreed fuel level and cleanliness condition.</li>
                                <li class="flex items-start gap-2"><span class="text-red-600 font-bold">&bull;</span> Extensions require prior KLX approval before the original return time.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- Right Sticky Booking Card --}}
                <div class="lg:col-span-5 lg:sticky lg:top-24">
                    <form action="{{ route('booking.checkout', $vehicle) }}" method="GET"
                        x-data="{
                            ...window.kalixAvailabilityState({
                                availabilityUrl: @js(route('catalog.availability', $vehicle)),
                                vehicleStatus: @js($vehicle->status),
                                pickup: '{{ $prefillPickup }}',
                                ret: '{{ $prefillReturn }}',
                                totalUnits: {{ (int) $availability['total_units'] }},
                                availableUnits: {{ (int) $availability['available_units'] }},
                                isAvailable: {{ $availability['is_available'] ? 'true' : 'false' }},
                                validDates: {{ $availability['valid_dates'] ? 'true' : 'false' }},
                                dateError: @js($availability['error'] ?? ''),
                            }),
                            dailyRate: {{ (float) $vehicle->daily_rate }},
                            selectedAddons: @js($addons->where('is_mandatory', true)->pluck('id')->map(fn($id) => (string) $id)->values()->all()),
                            addons: @js($addons->map(fn($a) => ['id' => $a->id, 'name' => $a->name, 'type' => $a->pricing_type, 'price' => (float) $a->price, 'is_mandatory' => (bool) $a->is_mandatory])),
                            get days() {
                                const p = new Date(this.pickup);
                                const r = new Date(this.ret);
                                if (isNaN(p) || isNaN(r) || r <= p) return 1;
                                const hrs = (r - p) / (1000 * 60 * 60);
                                return Math.max(1, Math.ceil(hrs / 24));
                            },
                            get baseTotal() {
                                return this.dailyRate * this.days;
                            },
                            get addonsTotal() {
                                return this.addons
                                    .filter(a => this.selectedAddons.includes(String(a.id)))
                                    .reduce((sum, a) => sum + (a.type === 'per_day' ? a.price * this.days : a.price), 0);
                            },
                            get grandTotal() {
                                return this.baseTotal + this.addonsTotal;
                            }
                        }"
                        class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-5">

                        <div class="flex items-baseline justify-between pb-4 border-b border-gray-100">
                            <div>
                                <span class="text-3xl font-black text-gray-950">₱{{ number_format((float) $vehicle->daily_rate, 0) }}</span>
                                <span class="text-sm text-gray-500">/ day</span>
                            </div>
                            <x-status-badge :status="$vehicle->status" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Pickup Date & Time</label>
                                <input type="datetime-local" name="pickup_datetime" x-model="pickup" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Return Date & Time</label>
                                <input type="datetime-local" name="return_datetime" x-model="ret" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>
                        </div>

                        <x-live-availability-banner :availability="$availability" :vehicle="$vehicle" />

                        @if($addons->isNotEmpty())
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-2">Add-ons &amp; Required Fees</label>
                                <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                                    @foreach($addons as $addon)
                                        <div x-data="{ openInfo: false }" class="rounded-xl border {{ $addon->is_mandatory ? 'border-red-200 bg-red-50/40' : ($addon->is_insurance ? 'border-blue-200 bg-blue-50/40' : 'border-gray-200 hover:border-gray-300') }} p-2.5 text-xs">
                                            <label class="flex items-center justify-between gap-3 {{ $addon->is_mandatory ? 'cursor-default' : 'cursor-pointer' }}">
                                                <span class="flex items-center gap-2.5 flex-wrap">
                                                    @if($addon->is_mandatory)
                                                        <input type="hidden" name="addons[]" value="{{ $addon->id }}">
                                                        <input type="checkbox" checked disabled class="rounded border-red-300 text-red-600 opacity-80 cursor-not-allowed">
                                                    @else
                                                        <input type="checkbox" name="addons[]" value="{{ $addon->id }}" x-model="selectedAddons" class="rounded border-gray-300 text-red-600 focus:ring-red-600">
                                                    @endif
                                                    <span class="font-semibold text-gray-900">{{ $addon->name }}</span>
                                                    @if($addon->is_mandatory)
                                                        <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700 text-[10px] font-bold">Required</span>
                                                    @elseif($addon->is_delivery_fee)
                                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">For Delivery</span>
                                                    @elseif($addon->is_insurance)
                                                        <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 text-[10px] font-bold">Protection</span>
                                                    @endif
                                                </span>
                                                <span class="font-bold {{ $addon->is_mandatory ? 'text-red-700' : ($addon->is_insurance ? 'text-blue-700' : 'text-gray-700') }} shrink-0">{{ $addon->formatted_price }}</span>
                                            </label>
                                            @if($addon->description)
                                                <div class="mt-1.5 pl-6">
                                                    <button type="button" @click="openInfo = !openInfo" class="text-[11px] font-semibold text-red-600 hover:underline cursor-pointer">
                                                        <span x-text="openInfo ? 'Hide details' : '{{ $addon->is_insurance ? 'What does this insurance cover?' : 'View details' }}'"></span>
                                                    </button>
                                                    <div x-show="openInfo" class="mt-1.5 text-[11px] text-gray-600 leading-relaxed whitespace-pre-line bg-white/80 rounded-lg p-2 border border-gray-200">{{ $addon->description }}</div>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="bg-[#F8F9FA] rounded-xl p-4 space-y-2 text-sm border border-gray-200">
                            <div class="flex justify-between text-gray-600">
                                <span>₱{{ number_format((float) $vehicle->daily_rate, 0) }} &times; <span x-text="days"></span> day(s)</span>
                                <span class="font-semibold text-gray-900">₱<span x-text="baseTotal.toLocaleString()"></span></span>
                            </div>
                            <div class="flex justify-between text-gray-600" x-show="addonsTotal > 0">
                                <span>Add-ons</span>
                                <span class="font-semibold text-gray-900">₱<span x-text="addonsTotal.toLocaleString()"></span></span>
                            </div>
                            <div class="pt-2 border-t border-gray-200 flex justify-between font-black text-gray-950 text-base">
                                <span>Estimated Total</span>
                                <span>₱<span x-text="grandTotal.toLocaleString()"></span></span>
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="!canBook()"
                            :class="canBook() ? 'bg-red-600 hover:bg-red-700 text-white shadow-sm cursor-pointer' : 'bg-gray-200 text-gray-500 cursor-not-allowed'"
                            class="w-full py-3 rounded-xl font-semibold text-sm transition"
                        >
                            <span x-text="vehicleStatus === 'maintenance' ? 'Currently Under Maintenance' : (!validDates ? 'Select Valid Rental Dates' : (availableUnits <= 0 ? 'Fully Booked for Selected Dates' : 'Book now'))">
                                {{ $vehicle->status === 'maintenance' ? 'Currently Under Maintenance' : (($availability['available_units'] ?? 0) <= 0 ? 'Fully Booked for Selected Dates' : 'Book now') }}
                            </span>
                        </button>

                        <a href="{{ route('inquiry.create', ['vehicle_id' => $vehicle->id]) }}" class="block text-center text-xs font-semibold text-gray-600 hover:text-red-600 transition">
                            Have a question about this vehicle? Send an inquiry
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

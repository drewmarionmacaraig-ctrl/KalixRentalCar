@extends('layouts.app')

@section('title', 'Reserve ' . $vehicle->name . ' — Kalix Car Rental Palawan')
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <x-booking-stepper :currentStep="1" />

    <div class="bg-[#F8F9FA] py-10">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-6">
                <h1 class="text-2xl sm:text-3xl font-black text-gray-950">Reserve your vehicle</h1>
                <p class="text-sm text-gray-600 mt-1">Complete your renter, driver, and trip details below.</p>
            </div>

            @if($errors->any())
                <div class="mb-6 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('booking.checkout.store', $vehicle) }}" method="POST" enctype="multipart/form-data"
                x-data="{
                    ...window.kalixAvailabilityState({
                        availabilityUrl: @js(route('catalog.availability', $vehicle)),
                        vehicleStatus: @js($vehicle->status),
                        pickup: '{{ old('pickup_datetime', $pickup->format('Y-m-d\TH:i')) }}',
                        ret: '{{ old('return_datetime', $return->format('Y-m-d\TH:i')) }}',
                        totalUnits: {{ (int) $availability['total_units'] }},
                        availableUnits: {{ (int) $availability['available_units'] }},
                        isAvailable: {{ $availability['is_available'] ? 'true' : 'false' }},
                        validDates: {{ $availability['valid_dates'] ? 'true' : 'false' }},
                        dateError: @js($availability['error'] ?? ''),
                        refreshOnInit: {{ old('pickup_datetime') || old('return_datetime') ? 'true' : 'false' }},
                    }),
                    dailyRate: {{ (float) $vehicle->daily_rate }},
                    fulfillmentType: '{{ old('fulfillment_type', $addons->where('is_delivery_fee', true)->pluck('id')->intersect($selectedAddonIds)->isNotEmpty() ? 'delivery' : 'pickup') }}',
                    deliveryAddress: @js(old('fulfillment_type') === 'delivery' ? old('pickup_location', '') : ''),
                    selectedAddons: @js(collect((array) old('addons', $selectedAddonIds))->merge($addons->where('is_mandatory', true)->pluck('id'))->map(fn($id) => (string) $id)->unique()->values()->all()),
                    addons: @js($addons->map(fn($a) => ['id' => $a->id, 'name' => $a->name, 'type' => $a->pricing_type, 'price' => (float) $a->price, 'is_insurance' => (bool) $a->is_insurance, 'is_mandatory' => (bool) $a->is_mandatory, 'is_delivery_fee' => (bool) $a->is_delivery_fee])),
                    paymentMethodDetails: @js($paymentMethods->keyBy('code')->map(fn($pm) => [
                        'name' => $pm->name,
                        'account_name' => $pm->account_name,
                        'account_number' => $pm->account_number,
                        'instructions' => $pm->instructions,
                        'qr_url' => $pm->qr_url,
                    ])),
                    paymentOption: '{{ old('payment_option', 'down_payment') }}',
                    paymentMethod: '{{ old('payment_method', $paymentMethods->first()?->code ?? 'credit_card') }}',
                    dpType: '{{ $settings->down_payment_type }}',
                    dpPercent: {{ (float) $settings->down_payment_percentage }},
                    dpFixed: {{ (float) $settings->down_payment_fixed_amount }},
                    ccFeePercent: {{ (float) $settings->credit_card_fee_percentage }},
                    get days() {
                        const p = new Date(this.pickup);
                        const r = new Date(this.ret);
                        if (isNaN(p) || isNaN(r) || r <= p) return 1;
                        return Math.max(1, Math.ceil(((r - p) / 3600000) / 24));
                    },
                    get baseAmount() {
                        return this.dailyRate * this.days;
                    },
                    get activeAddons() {
                        return this.addons.filter(a => {
                            if (a.is_mandatory) return true;
                            if (a.is_delivery_fee) return this.fulfillmentType === 'delivery';
                            return this.selectedAddons.includes(String(a.id));
                        });
                    },
                    get addonsAmount() {
                        return this.activeAddons
                            .reduce((sum, a) => sum + (a.type === 'per_day' ? a.price * this.days : a.price), 0);
                    },
                    get processingFee() {
                        if (this.paymentMethod !== 'credit_card') return 0;
                        return Math.round((this.baseAmount + this.addonsAmount) * (this.ccFeePercent / 100) * 100) / 100;
                    },
                    get totalAmount() {
                        return this.baseAmount + this.addonsAmount + this.processingFee;
                    },
                    get downPaymentAmount() {
                        if (this.dpType === 'fixed') return Math.min(this.totalAmount, this.dpFixed);
                        return Math.round(this.totalAmount * (this.dpPercent / 100) * 100) / 100;
                    },
                    get amountDueNow() {
                        return this.paymentOption === 'full' ? this.totalAmount : this.downPaymentAmount;
                    },
                    get remainingBalance() {
                        return Math.max(0, this.totalAmount - this.amountDueNow);
                    }
                }"
                class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                @csrf

                <div class="lg:col-span-8 space-y-6">
                    {{-- Renter Details --}}
                    <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
                        <h2 class="text-base font-bold text-gray-950">Renter details</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Renter Full Name *</label>
                                <input type="text" name="renter_name" value="{{ old('renter_name') }}" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Contact No. *</label>
                                <input type="text" name="contact_no" value="{{ old('contact_no') }}" required placeholder="09XX-XXX-XXXX" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address</label>
                                <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Driver's License No. *</label>
                                <input type="text" name="drivers_license_no" value="{{ old('drivers_license_no') }}" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Government ID No. *</label>
                                <input type="text" name="government_id_no" value="{{ old('government_id_no') }}" required placeholder="Passport / UMID / PhilSys / National ID" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>

                            {{-- Driver's License Image Upload --}}
                            <div x-data="{ preview: '', fileName: '' }">
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Driver's License Photo *</label>
                                <div class="mb-2 aspect-[16/10] rounded-xl border border-gray-200 bg-[#F8F9FA] flex items-center justify-center overflow-hidden">
                                    <template x-if="preview">
                                        <img :src="preview" alt="Driver's License Preview" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!preview">
                                        <span class="text-[11px] font-medium text-gray-400">Driver's License Preview</span>
                                    </template>
                                </div>
                                <label class="flex items-center justify-between gap-2 rounded-xl border border-dashed border-gray-300 hover:border-red-500 bg-[#F8F9FA] px-3 py-2.5 cursor-pointer transition">
                                    <span class="text-xs text-gray-600 truncate" x-text="fileName || 'Upload Driver\'s License...'"></span>
                                    <span class="px-3 py-1 rounded-lg bg-red-600 text-white text-xs font-semibold shrink-0">Choose Image</span>
                                    <input type="file" name="drivers_license_image" accept="image/*" required @change="if($event.target.files[0]) { fileName = $event.target.files[0].name; preview = URL.createObjectURL($event.target.files[0]); }" class="sr-only">
                                </label>
                            </div>

                            {{-- Government ID Image Upload --}}
                            <div x-data="{ preview: '', fileName: '' }">
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Government ID Photo *</label>
                                <div class="mb-2 aspect-[16/10] rounded-xl border border-gray-200 bg-[#F8F9FA] flex items-center justify-center overflow-hidden">
                                    <template x-if="preview">
                                        <img :src="preview" alt="Government ID Preview" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!preview">
                                        <span class="text-[11px] font-medium text-gray-400">Government ID Preview</span>
                                    </template>
                                </div>
                                <label class="flex items-center justify-between gap-2 rounded-xl border border-dashed border-gray-300 hover:border-red-500 bg-[#F8F9FA] px-3 py-2.5 cursor-pointer transition">
                                    <span class="text-xs text-gray-600 truncate" x-text="fileName || 'Upload Government ID...'"></span>
                                    <span class="px-3 py-1 rounded-lg bg-red-600 text-white text-xs font-semibold shrink-0">Choose Image</span>
                                    <input type="file" name="government_id_image" accept="image/*" required @change="if($event.target.files[0]) { fileName = $event.target.files[0].name; preview = URL.createObjectURL($event.target.files[0]); }" class="sr-only">
                                </label>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-gray-100">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Authorized Drivers (if different from renter)</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Primary Driver Name</label>
                                    <input type="text" name="primary_driver_name" value="{{ old('primary_driver_name') }}" placeholder="Defaults to Renter Name" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Primary Driver License No.</label>
                                    <input type="text" name="primary_driver_license" value="{{ old('primary_driver_license') }}" placeholder="Defaults to Renter License" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Additional Driver Name (Optional)</label>
                                    <input type="text" name="additional_driver_name" value="{{ old('additional_driver_name') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Additional Driver License No.</label>
                                    <input type="text" name="additional_driver_license" value="{{ old('additional_driver_license') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Trip Details --}}
                    <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
                        <h2 class="text-base font-bold text-gray-950">Trip details</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Rental Start Date & Time *</label>
                                <input type="datetime-local" name="pickup_datetime" x-model="pickup" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Return Date & Time *</label>
                                <input type="datetime-local" name="return_datetime" x-model="ret" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>
                            <div class="sm:col-span-2">
                                <x-live-availability-banner :availability="$availability" :vehicle="$vehicle" />
                            </div>

                            @php $deliveryAddon = $addons->firstWhere('is_delivery_fee', true); @endphp
                            <div class="sm:col-span-2 space-y-2">
                                <label class="block text-xs font-semibold text-gray-700">Handover / Delivery Option *</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="flex items-center justify-between p-3.5 rounded-xl border-2 cursor-pointer transition"
                                           :class="fulfillmentType === 'pickup' ? 'border-red-600 bg-red-50/40' : 'border-gray-200'">
                                        <span class="flex items-center gap-2.5">
                                            <input type="radio" name="fulfillment_type" value="pickup" x-model="fulfillmentType" class="text-red-600 focus:ring-red-600">
                                            <span>
                                                <span class="block text-xs font-bold text-gray-950">Pick up at KLX Office</span>
                                                <span class="block text-[11px] text-gray-500">Foton Tagburos, Puerto Princesa</span>
                                            </span>
                                        </span>
                                        <span class="text-xs font-bold text-emerald-700">Free</span>
                                    </label>

                                    <label class="flex items-center justify-between p-3.5 rounded-xl border-2 cursor-pointer transition"
                                           :class="fulfillmentType === 'delivery' ? 'border-red-600 bg-red-50/40' : 'border-gray-200'">
                                        <span class="flex items-center gap-2.5">
                                            <input type="radio" name="fulfillment_type" value="delivery" x-model="fulfillmentType" class="text-red-600 focus:ring-red-600">
                                            <span>
                                                <span class="block text-xs font-bold text-gray-950">Deliver Vehicle to Me</span>
                                                <span class="block text-[11px] text-gray-500">Airport, Hotel, or Custom Address</span>
                                            </span>
                                        </span>
                                        <span class="text-xs font-bold text-red-600">
                                            {{ $deliveryAddon ? '+' . $deliveryAddon->formatted_price : 'Delivery' }}
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1" x-text="fulfillmentType === 'delivery' ? 'Delivery Location (Airport / Hotel / Address) *' : 'Pickup Location *'">Pickup Location *</label>
                                <template x-if="fulfillmentType === 'pickup'">
                                    <input type="text" name="pickup_location" value="Foton Tagburos, Puerto Princesa" readonly class="w-full rounded-lg border border-gray-200 bg-gray-50 text-gray-600 px-3 py-2 text-sm">
                                </template>
                                <template x-if="fulfillmentType === 'delivery'">
                                    <input type="text" name="pickup_location" x-model="deliveryAddress" required placeholder="e.g. Puerto Princesa Airport / Hotel Name" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                                </template>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Return Location *</label>
                                <input type="text" name="return_location" value="{{ old('return_location', 'Foton Tagburos, Puerto Princesa') }}" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Route / Intended Use</label>
                                <input type="text" name="route_intended_use" value="{{ old('route_intended_use', 'Puerto Princesa / Palawan Tour') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                            </div>
                        </div>
                    </div>

                    {{-- Add-ons --}}
                    @if($addons->isNotEmpty())
                        <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
                            <h2 class="text-base font-bold text-gray-950">Add-ons &amp; Required Fees</h2>
                            <div class="grid grid-cols-1 gap-3">
                                @foreach($addons as $addon)
                                    @if($addon->is_delivery_fee)
                                        <div x-data="{ openDetails: false }"
                                             :class="fulfillmentType === 'delivery' ? 'border-amber-300 bg-amber-50/40' : 'border-gray-200 hover:border-gray-300'"
                                             class="rounded-xl border p-3.5 transition">
                                            <label class="flex items-start justify-between gap-3 cursor-pointer">
                                                <span class="flex items-start gap-2.5">
                                                    <template x-if="fulfillmentType === 'delivery'">
                                                        <span>
                                                            <input type="hidden" name="addons[]" value="{{ $addon->id }}">
                                                            <input type="checkbox" checked disabled class="mt-0.5 rounded border-amber-400 text-red-600 opacity-80 cursor-not-allowed">
                                                        </span>
                                                    </template>
                                                    <template x-if="fulfillmentType !== 'delivery'">
                                                        <input type="checkbox" @change="fulfillmentType = 'delivery'" class="mt-0.5 rounded border-gray-300 text-red-600 focus:ring-red-600">
                                                    </template>
                                                    <span>
                                                        <span class="inline-flex items-center gap-2 flex-wrap">
                                                            <span class="text-sm font-semibold text-gray-900">{{ $addon->name }}</span>
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                                  :class="fulfillmentType === 'delivery' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-600'"
                                                                  x-text="fulfillmentType === 'delivery' ? 'Required for Delivery' : 'Applies on Delivery'"></span>
                                                        </span>
                                                    </span>
                                                </span>
                                                <span class="text-xs font-bold text-red-600 shrink-0">{{ $addon->formatted_price }}</span>
                                            </label>
                                            @if($addon->description)
                                                <div class="mt-2 pl-6">
                                                    <button type="button" @click="openDetails = !openDetails" class="text-[11px] font-semibold text-red-600 hover:underline cursor-pointer">
                                                        <span x-text="openDetails ? 'Hide details' : 'View details'"></span>
                                                    </button>
                                                    <div x-show="openDetails" class="mt-1.5 text-xs text-gray-600 leading-relaxed whitespace-pre-line bg-white rounded-lg p-3 border border-gray-200">{{ $addon->description }}</div>
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <div x-data="{ openDetails: {{ $addon->is_insurance ? 'true' : 'false' }} }"
                                             class="rounded-xl border {{ $addon->is_mandatory ? 'border-red-200 bg-red-50/30' : ($addon->is_insurance ? 'border-blue-200 bg-blue-50/30' : 'border-gray-200 hover:border-gray-300') }} p-3.5">
                                            <label class="flex items-start justify-between gap-3 {{ $addon->is_mandatory ? 'cursor-default' : 'cursor-pointer' }}">
                                                <span class="flex items-start gap-2.5">
                                                    @if($addon->is_mandatory)
                                                        <input type="hidden" name="addons[]" value="{{ $addon->id }}">
                                                        <input type="checkbox" checked disabled class="mt-0.5 rounded border-red-300 text-red-600 opacity-80 cursor-not-allowed">
                                                    @else
                                                        <input type="checkbox" name="addons[]" value="{{ $addon->id }}" x-model="selectedAddons" class="mt-0.5 rounded border-gray-300 text-red-600 focus:ring-red-600">
                                                    @endif
                                                    <span>
                                                        <span class="inline-flex items-center gap-2 flex-wrap">
                                                            <span class="text-sm font-semibold text-gray-900">{{ $addon->name }}</span>
                                                            @if($addon->is_mandatory)
                                                                <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-bold">Required</span>
                                                            @elseif($addon->is_insurance)
                                                                <span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[10px] font-bold">Optional Protection</span>
                                                            @endif
                                                        </span>
                                                    </span>
                                                </span>
                                                <span class="text-xs font-bold text-red-600 shrink-0">{{ $addon->formatted_price }}</span>
                                            </label>
                                            @if($addon->description)
                                                <div class="mt-2 pl-6">
                                                    <button type="button" @click="openDetails = !openDetails" class="text-[11px] font-semibold text-red-600 hover:underline cursor-pointer">
                                                        <span x-text="openDetails ? 'Hide details' : '{{ $addon->is_insurance ? 'What Does Our Premium Insurance Cover?' : 'View details' }}'"></span>
                                                    </button>
                                                    <div x-show="openDetails" class="mt-1.5 text-xs text-gray-600 leading-relaxed whitespace-pre-line bg-white rounded-lg p-3 border border-gray-200">{{ $addon->description }}</div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Payment Option & Method --}}
                    <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-5">
                        <div>
                            <h2 class="text-base font-bold text-gray-950 mb-3">Payment option</h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="flex items-center justify-between p-4 rounded-xl border-2 cursor-pointer transition" :class="paymentOption === 'down_payment' ? 'border-red-600 bg-red-50/40' : 'border-gray-200'">
                                    <span class="flex items-center gap-3">
                                        <input type="radio" name="payment_option" value="down_payment" x-model="paymentOption" class="text-red-600 focus:ring-red-600">
                                        <span>
                                            <span class="block text-sm font-bold text-gray-950">Down payment</span>
                                            <span class="block text-xs text-gray-500">
                                                {{ $settings->down_payment_type === 'fixed' ? 'Fixed ₱' . number_format((float) $settings->down_payment_fixed_amount, 0) : number_format((float) $settings->down_payment_percentage, 0) . '% of total' }} (Non-refundable)
                                            </span>
                                        </span>
                                    </span>
                                    <span class="text-sm font-black text-red-600">₱<span x-text="downPaymentAmount.toLocaleString()"></span></span>
                                </label>

                                <label class="flex items-center justify-between p-4 rounded-xl border-2 cursor-pointer transition" :class="paymentOption === 'full' ? 'border-red-600 bg-red-50/40' : 'border-gray-200'">
                                    <span class="flex items-center gap-3">
                                        <input type="radio" name="payment_option" value="full" x-model="paymentOption" class="text-red-600 focus:ring-red-600">
                                        <span>
                                            <span class="block text-sm font-bold text-gray-950">Full payment</span>
                                            <span class="block text-xs text-gray-500">Settle 100% upfront</span>
                                        </span>
                                    </span>
                                    <span class="text-sm font-black text-gray-950">₱<span x-text="totalAmount.toLocaleString()"></span></span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <h2 class="text-base font-bold text-gray-950 mb-3">Payment method</h2>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                @foreach($paymentMethods as $pm)
                                    <label class="p-3 rounded-xl border-2 text-center cursor-pointer transition text-xs font-bold" :class="paymentMethod === '{{ $pm->code }}' ? 'border-red-600 bg-red-50/40 text-red-700' : 'border-gray-200 text-gray-700'">
                                        <input type="radio" name="payment_method" value="{{ $pm->code }}" x-model="paymentMethod" class="sr-only">
                                        {{ $pm->name }}
                                    </label>
                                @endforeach
                                @if($settings->credit_card_enabled)
                                    <label class="p-3 rounded-xl border-2 text-center cursor-pointer transition text-xs font-bold" :class="paymentMethod === 'credit_card' ? 'border-red-600 bg-red-50/40 text-red-700' : 'border-gray-200 text-gray-700'">
                                        <input type="radio" name="payment_method" value="credit_card" x-model="paymentMethod" class="sr-only">
                                        Credit Card (+{{ number_format((float) $settings->credit_card_fee_percentage, 0) }}%)
                                    </label>
                                @endif
                            </div>

                            {{-- Selected Payment Method Details Preview --}}
                            <template x-if="paymentMethod === 'credit_card'">
                                <div class="mt-3 rounded-xl border border-gray-200 bg-[#F8F9FA] p-4 text-xs text-gray-700 space-y-1">
                                    <div class="font-bold text-gray-950">Credit Card Payment</div>
                                    <div>Includes a <strong>{{ number_format((float) $settings->credit_card_fee_percentage, 0) }}%</strong> processing fee. You will upload your POS receipt or confirmation screenshot on the Payment step.</div>
                                </div>
                            </template>
                            <template x-if="paymentMethod !== 'credit_card' && paymentMethodDetails[paymentMethod]">
                                <div x-data="{ showCheckoutQr: false }" class="mt-3 rounded-xl border border-gray-200 bg-[#F8F9FA] p-4 flex items-center justify-between gap-4">
                                    <div class="text-xs text-gray-700 space-y-1">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-red-600" x-text="paymentMethodDetails[paymentMethod].name"></div>
                                        <div x-show="paymentMethodDetails[paymentMethod].account_name">
                                            Account Name: <strong class="text-gray-950" x-text="paymentMethodDetails[paymentMethod].account_name"></strong>
                                        </div>
                                        <div x-show="paymentMethodDetails[paymentMethod].account_number">
                                            Account Number: <strong class="text-gray-950 text-sm" x-text="paymentMethodDetails[paymentMethod].account_number"></strong>
                                        </div>
                                        <div class="text-gray-500" x-show="paymentMethodDetails[paymentMethod].instructions" x-text="paymentMethodDetails[paymentMethod].instructions"></div>
                                    </div>
                                    <template x-if="paymentMethodDetails[paymentMethod].qr_url">
                                        <div class="shrink-0">
                                            <button type="button"
                                                    @click="showCheckoutQr = true"
                                                    title="Click to enlarge QR code"
                                                    class="group relative w-20 h-20 rounded-xl border border-gray-200 hover:border-red-500 bg-white p-1.5 flex items-center justify-center cursor-pointer transition">
                                                <img :src="paymentMethodDetails[paymentMethod].qr_url" :alt="paymentMethodDetails[paymentMethod].name + ' QR'" class="w-full h-full object-contain rounded">
                                                <span class="absolute inset-x-1 bottom-1 rounded bg-black/75 text-white text-[9px] font-semibold py-0.5 group-hover:bg-red-600 transition">Enlarge</span>
                                            </button>

                                            <div x-show="showCheckoutQr"
                                                 x-cloak
                                                 @keydown.escape.window="showCheckoutQr = false"
                                                 @click.self="showCheckoutQr = false"
                                                 style="background-color: rgba(0, 0, 0, 0.78);"
                                                 class="fixed inset-0 z-50 flex items-center justify-center p-4">
                                                <div class="relative bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-4">
                                                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                                                        <div>
                                                            <div class="text-xs font-bold uppercase tracking-wider text-red-600" x-text="paymentMethodDetails[paymentMethod].name"></div>
                                                            <div class="text-sm font-bold text-gray-950" x-show="paymentMethodDetails[paymentMethod].account_name" x-text="paymentMethodDetails[paymentMethod].account_name"></div>
                                                            <div class="text-xs font-semibold text-gray-600" x-show="paymentMethodDetails[paymentMethod].account_number" x-text="paymentMethodDetails[paymentMethod].account_number"></div>
                                                        </div>
                                                        <button type="button" @click="showCheckoutQr = false" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-700 flex items-center justify-center font-bold cursor-pointer">&times;</button>
                                                    </div>
                                                    <div class="bg-[#F8F9FA] rounded-xl p-3 flex items-center justify-center">
                                                        <img :src="paymentMethodDetails[paymentMethod].qr_url" :alt="paymentMethodDetails[paymentMethod].name + ' QR'" style="max-height: 70vh;" class="w-auto object-contain rounded-lg">
                                                    </div>
                                                    <div class="flex justify-end gap-2">
                                                        <a :href="paymentMethodDetails[paymentMethod].qr_url" download class="px-3.5 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition">Download QR</a>
                                                        <button type="button" @click="showCheckoutQr = false" class="px-3.5 py-2 rounded-lg border border-gray-300 text-gray-700 text-xs font-semibold cursor-pointer">Close</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <button type="submit"
                        :disabled="!canBook()"
                        :class="canBook() ? 'bg-red-600 hover:bg-red-700 text-white shadow-sm cursor-pointer' : 'bg-gray-200 text-gray-500 cursor-not-allowed'"
                        class="w-full py-3.5 rounded-xl font-semibold text-sm transition">
                        <span x-text="canBook() ? 'Continue to Rental Agreement →' : (vehicleStatus === 'maintenance' ? 'Currently Under Maintenance' : (!validDates ? 'Select Valid Rental Dates' : 'Fully Booked for Selected Dates'))">
                            {{ $availability['available_units'] > 0 && $availability['valid_dates'] ? 'Continue to Rental Agreement →' : 'Fully Booked for Selected Dates' }}
                        </span>
                    </button>
                </div>

                {{-- Sticky Booking Summary --}}
                <div class="lg:col-span-4 lg:sticky lg:top-24">
                    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-4">
                        <h2 class="text-base font-bold text-gray-950">Booking summary</h2>
                        <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
                            <img src="{{ $vehicle->image_url }}" alt="{{ $vehicle->name }}" class="w-16 h-12 rounded-lg object-cover bg-gray-100 shrink-0">
                            <div>
                                <div class="font-bold text-gray-950 text-sm">{{ $vehicle->name }}</div>
                                <div class="text-xs text-gray-500">{{ $vehicle->category }} &bull; {{ $vehicle->fuel_type }}</div>
                                <div class="text-[11px] font-semibold mt-0.5"
                                     :class="(!validDates || vehicleStatus === 'maintenance' || availableUnits <= 0) ? 'text-red-600' : 'text-emerald-700'"
                                     x-text="availabilityMessage()">
                                    {{ $availability['available_units'] }} of {{ $availability['total_units'] }} {{ Str::plural('unit', $availability['total_units']) }} available
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between text-gray-600">
                                <span>Base rate (<span x-text="days"></span>d &times; ₱{{ number_format((float) $vehicle->daily_rate, 0) }})</span>
                                <span class="font-semibold text-gray-900">₱<span x-text="baseAmount.toLocaleString()"></span></span>
                            </div>
                            <div class="flex justify-between text-gray-600" x-show="addonsAmount > 0">
                                <span>Add-ons</span>
                                <span class="font-semibold text-gray-900">₱<span x-text="addonsAmount.toLocaleString()"></span></span>
                            </div>
                            <template x-for="addon in activeAddons" :key="addon.id">
                                <div class="flex justify-between text-xs text-gray-600">
                                    <span x-text="addon.name + (addon.type === 'per_day' ? ' (' + days + 'd)' : '')"></span>
                                    <span class="font-semibold text-gray-900">₱<span x-text="(addon.type === 'per_day' ? addon.price * days : addon.price).toLocaleString()"></span></span>
                                </div>
                            </template>
                            <div class="flex justify-between text-gray-600" x-show="processingFee > 0">
                                <span>Credit Card Fee ({{ number_format((float) $settings->credit_card_fee_percentage, 0) }}%)</span>
                                <span class="font-semibold text-gray-900">₱<span x-text="processingFee.toLocaleString()"></span></span>
                            </div>
                            <div class="pt-2 border-t border-gray-200 flex justify-between font-black text-gray-950 text-base">
                                <span>Total</span>
                                <span>₱<span x-text="totalAmount.toLocaleString()"></span></span>
                            </div>
                            <div class="bg-[#F8F9FA] rounded-xl p-3 border border-gray-200 space-y-1 text-xs mt-2">
                                <div class="flex justify-between font-bold text-red-600">
                                    <span>Due Now</span>
                                    <span>₱<span x-text="amountDueNow.toLocaleString()"></span></span>
                                </div>
                                <div class="flex justify-between text-gray-600" x-show="remainingBalance > 0">
                                    <span>Remaining Balance (on pickup)</span>
                                    <span class="font-semibold text-gray-900">₱<span x-text="remainingBalance.toLocaleString()"></span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

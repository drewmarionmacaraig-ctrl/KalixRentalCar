@extends('layouts.admin')

@section('header', $addon->exists ? 'Edit add-on' : 'Add add-on')

@section('content')
    <form action="{{ $addon->exists ? route('admin.addons.update', $addon) : route('admin.addons.store') }}" method="POST"
          x-data="{
              name: @js(old('name', $addon->name ?? '')),
              description: @js(old('description', $addon->description ?? '')),
              isInsurance: {{ old('is_insurance', $addon->is_insurance) ? 'true' : 'false' }},
              applyInsuranceTemplate() {
                  if (!this.name.trim()) this.name = 'Premium Insurance';
                  this.isInsurance = true;
                  this.description = '₱200,000 Insurance Coverage – Provides coverage of up to ₱200,000, depending on the vehicle\'s passenger capacity.\nHow It Works: Provides additional protection in case of an accident. The participation fee and applicable deductibles remain your responsibility. If the vehicle is unable to operate due to an accident, 20% of the daily rental rate will still be charged for each affected day.\nWhy Is It Important? Gives you added peace of mind and financial protection, subject to the policy\'s terms and conditions.';
              }
          }"
          class="max-w-2xl bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
        @csrf
        @if($addon->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Applies to Vehicle</label>
                <select name="vehicle_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                    <option value="">All Vehicles (Use Vehicle Type Scope)</option>
                    @foreach($vehicles as $v)
                        <option value="{{ $v->id }}" @selected(old('vehicle_id', $addon->vehicle_id) == $v->id)>
                            {{ $v->name }}@if($v->plate_number) ({{ $v->plate_number }})@endif — ₱{{ number_format((float) $v->daily_rate, 0) }}/day
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Vehicle Type Scope</label>
                <select name="applies_to_scope" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                    <option value="all" @selected(old('applies_to_scope', $addon->applies_to_scope ?? 'all') === 'all')>All Vehicles (4-Wheels &amp; Motorcycles)</option>
                    <option value="four_wheels" @selected(old('applies_to_scope', $addon->applies_to_scope) === 'four_wheels')>4-Wheels Only (Cars, SUVs, Vans, Pick-ups)</option>
                    <option value="motorcycle" @selected(old('applies_to_scope', $addon->applies_to_scope) === 'motorcycle')>Motorcycles Only</option>
                </select>
            </div>
        </div>
        <p class="text-[11px] text-gray-400 -mt-2">Pick "4-Wheels Only" for car-only fees like Carwash, or pick a specific unit for vehicle-specific rates.</p>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label class="block text-xs font-semibold text-gray-700">Add-on Name *</label>
                <button type="button" @click="applyInsuranceTemplate()" class="text-[11px] font-semibold text-red-600 hover:underline cursor-pointer">
                    Fill Premium Insurance Template
                </button>
            </div>
            <input type="text" name="name" x-model="name" required placeholder="e.g. Premium Insurance, Child Safety Seat" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Description / Coverage Terms</label>
            <textarea name="description" x-model="description" rows="4" placeholder="Describe what is included (supports multi-line coverage details)..." class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600"></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Pricing Type *</label>
                <select name="pricing_type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                    <option value="per_day" @selected(old('pricing_type', $addon->pricing_type) === 'per_day')>Per Day</option>
                    <option value="flat" @selected(old('pricing_type', $addon->pricing_type) === 'flat')>Flat / One-time</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Price (₱) *</label>
                <input type="number" name="price" value="{{ old('price', $addon->price) }}" step="50" min="0" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
            </div>
        </div>

        <div class="space-y-2 pt-1">
            <label class="flex items-start gap-2.5 text-xs text-gray-700 cursor-pointer">
                <input type="checkbox" name="is_insurance" value="1" x-model="isInsurance"
                       @change="if(isInsurance && !description.trim()) { applyInsuranceTemplate(); }"
                       class="mt-0.5 rounded border-gray-300 text-red-600 focus:ring-red-600">
                <span>
                    <strong class="text-gray-900">Mark as Premium Insurance</strong>
                    <span class="block text-gray-500">Applies up to ₱200,000 accident coverage &amp; 20% daily accident downtime clause on the Rental Agreement &amp; PDF.</span>
                </span>
            </label>

            <label class="flex items-start gap-2.5 text-xs text-gray-700 cursor-pointer">
                <input type="checkbox" name="is_mandatory" value="1" @checked(old('is_mandatory', $addon->is_mandatory)) class="mt-0.5 rounded border-gray-300 text-red-600 focus:ring-red-600">
                <span>
                    <strong class="text-gray-900">Mandatory (Always required at checkout)</strong>
                    <span class="block text-gray-500">Automatically included and locked on every booking for matching vehicles (e.g. Carwash Fee for 4-wheels).</span>
                </span>
            </label>

            <label class="flex items-start gap-2.5 text-xs text-gray-700 cursor-pointer">
                <input type="checkbox" name="is_delivery_fee" value="1" @checked(old('is_delivery_fee', $addon->is_delivery_fee)) class="mt-0.5 rounded border-gray-300 text-red-600 focus:ring-red-600">
                <span>
                    <strong class="text-gray-900">Delivery Only (Mandatory when customer chooses Vehicle Delivery)</strong>
                    <span class="block text-gray-500">Free (₱0) when customer picks up at KLX Office; automatically charged &amp; locked when customer selects Vehicle Delivery.</span>
                </span>
            </label>

            <label class="flex items-center gap-2.5 text-xs font-semibold text-gray-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $addon->is_active)) class="rounded border-gray-300 text-red-600 focus:ring-red-600">
                Active (available to customers during checkout)
            </label>
        </div>

        <div class="flex items-center gap-3 pt-3">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold cursor-pointer">
                Save add-on
            </button>
            <a href="{{ route('admin.addons.index') }}" class="px-4 py-2.5 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold">Cancel</a>
        </div>
    </form>
@endsection

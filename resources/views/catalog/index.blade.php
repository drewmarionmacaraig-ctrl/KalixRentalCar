@extends('layouts.app')

@php
    $activeCategory = request('category');
    $hasExtraQuery = request()->hasAny(['search', 'pickup_datetime', 'return_datetime', 'max_price', 'fuel_type', 'transmission', 'seats', 'available_only']);
    $isPureCategoryPage = $activeCategory && ! $hasExtraQuery;

    $catalogTitle = $isPureCategoryPage
        ? "{$activeCategory} Rentals in Puerto Princesa, Palawan — Kalix Car Rental"
        : 'Browse Rental Cars, SUVs, Vans & Motorcycles — Kalix Car Rental Palawan';

    $catalogDesc = $isPureCategoryPage
        ? "Rent clean, reliable {$activeCategory} units in Puerto Princesa and Palawan with live unit availability, transparent rates, and digital booking."
        : 'Browse our full Puerto Princesa & Palawan rental fleet—Honda motorcycles, Wigo, Vios, Innova, Fortuner, Hiace vans, Hilux, Jimny, and BYD Seal 5.';

    $catalogCanonical = $isPureCategoryPage
        ? route('catalog.index', ['category' => $activeCategory])
        : route('catalog.index');

    $catalogSchemas = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_filter([
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Vehicles', 'item' => route('catalog.index')],
                $isPureCategoryPage ? ['@type' => 'ListItem', 'position' => 3, 'name' => $activeCategory, 'item' => $catalogCanonical] : null,
            ])),
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => $catalogTitle,
            'numberOfItems' => $vehicles->count(),
            'itemListElement' => $vehicles->values()->map(fn ($v, $idx) => [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => $v->name,
                'url' => route('catalog.show', $v),
            ])->all(),
        ],
    ];
@endphp

@section('title', $catalogTitle)
@section('meta_description', $catalogDesc)
@section('canonical', $catalogCanonical)
@if($hasExtraQuery)
    @section('meta_robots', 'noindex, follow')
@endif

@push('structured_data')
    @foreach($catalogSchemas as $schema)
        <x-json-ld :schema="$schema" />
    @endforeach
@endpush

@section('content')
    <div class="bg-[#F8F9FA] min-h-screen py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-8 space-y-4">
                <div>
                    <h1 class="text-3xl font-black text-gray-950">
                        {{ $isPureCategoryPage ? "{$activeCategory} rentals in Palawan" : 'Browse vehicles' }}
                    </h1>
                    <p class="text-sm text-gray-600 mt-1">Find the right self-drive or chauffeur-driven car for your Puerto Princesa, Sabang, San Vicente, or El Nido road trip.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <a href="{{ route('catalog.index') }}"
                       class="px-3.5 py-1.5 rounded-full border transition {{ ! $activeCategory ? 'bg-gray-950 text-white border-gray-950' : 'bg-white text-gray-700 border-gray-200 hover:border-red-500 hover:text-red-600' }}">
                        All Vehicles
                    </a>
                    @foreach($categories as $cat)
                        <a href="{{ route('catalog.index', ['category' => $cat]) }}"
                           class="px-3.5 py-1.5 rounded-full border transition {{ $activeCategory === $cat ? 'bg-red-600 text-white border-red-600' : 'bg-white text-gray-700 border-gray-200 hover:border-red-500 hover:text-red-600' }}">
                            {{ $cat }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                {{-- Left Sidebar Filters --}}
                <aside class="lg:col-span-3 bg-white rounded-2xl border border-gray-200 p-5 space-y-5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-gray-950 text-sm">Filters</h2>
                        <a href="{{ route('catalog.index') }}" class="text-xs font-semibold text-red-600 hover:underline">Reset</a>
                    </div>

                    <form action="{{ route('catalog.index') }}" method="GET" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Search</label>
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="e.g. Innova, Vios..." class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Pickup Date & Time</label>
                            <input type="datetime-local" name="pickup_datetime" value="{{ request('pickup_datetime') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Return Date & Time</label>
                            <input type="datetime-local" name="return_datetime" value="{{ request('return_datetime') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Class</label>
                            <select name="category" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                                <option value="">All Classes</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Fuel</label>
                            <select name="fuel_type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                                <option value="">Any Fuel</option>
                                @foreach($fuelTypes as $fuel)
                                    <option value="{{ $fuel }}" @selected(request('fuel_type') === $fuel)>{{ $fuel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Max Daily Rate (₱)</label>
                            <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="e.g. 4000" min="500" step="100" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-red-600 focus:ring-red-600">
                        </div>

                        <label class="flex items-center gap-2 text-xs text-gray-700 pt-1">
                            <input type="checkbox" name="available_only" value="1" @checked(request('available_only')) class="rounded border-gray-300 text-red-600 focus:ring-red-600">
                            Show only available for selected dates
                        </label>

                        <button type="submit" class="w-full py-2.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold transition cursor-pointer">
                            Apply filters
                        </button>
                    </form>
                </aside>

                {{-- Vehicle Grid --}}
                <div class="lg:col-span-9">
                    <div class="flex items-center justify-between mb-4 text-sm text-gray-600">
                        <span>Showing <strong class="text-gray-950">{{ $vehicles->count() }}</strong> vehicle(s)</span>
                        @if($pickup && $return)
                            <span class="text-xs bg-white border border-gray-200 px-3 py-1 rounded-full">
                                Dates: {{ $pickup->format('M d, g:i A') }} &ndash; {{ $return->format('M d, g:i A') }}
                            </span>
                        @endif
                    </div>

                    @if($vehicles->isEmpty())
                        <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center space-y-3">
                            <p class="text-gray-900 font-bold text-lg">No vehicles match your filters</p>
                            <p class="text-sm text-gray-500">Try clearing some filters or selecting different rental dates.</p>
                            <a href="{{ route('catalog.index') }}" class="inline-flex px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-semibold">Reset filters</a>
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                            @foreach($vehicles as $vehicle)
                                <x-vehicle-card :vehicle="$vehicle" :pickup="$pickup" :return="$return" />
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

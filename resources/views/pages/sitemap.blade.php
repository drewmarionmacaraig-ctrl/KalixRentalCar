@extends('layouts.app')

@section('title', 'Site Map — Kalix Car Rental Palawan')
@section('meta_description', 'Browse all public pages, legal policies, and available rental vehicles on Kalix Car Rental Palawan.')

@section('content')
    <div class="bg-[#F8F9FA] py-12">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-red-600">Navigation</span>
                    <h1 class="text-3xl font-black text-gray-950 mt-1">Site Map</h1>
                    <p class="text-sm text-gray-600 mt-1">Browse all pages, vehicle classes, and fleet units available on Kalix Car Rental Palawan.</p>
                </div>
                <a href="{{ route('sitemap.xml') }}" class="text-xs font-semibold text-gray-600 hover:text-red-600 border border-gray-300 bg-white px-3 py-1.5 rounded-lg">
                    XML Sitemap
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-3">
                    <h2 class="font-bold text-gray-950 text-sm uppercase tracking-wider text-red-600">Main Pages</h2>
                    <ul class="space-y-2 text-sm text-gray-700">
                        <li><a href="{{ route('home') }}" class="hover:text-red-600 transition">Home</a></li>
                        <li><a href="{{ route('catalog.index') }}" class="hover:text-red-600 transition">Browse Vehicles</a></li>
                        <li><a href="{{ route('home') }}#how-it-works" class="hover:text-red-600 transition">How It Works (4 Steps)</a></li>
                        <li><a href="{{ route('inquiry.create') }}" class="hover:text-red-600 transition">Contact / Send an Inquiry</a></li>
                        <li><a href="{{ route('admin.login') }}" class="hover:text-red-600 transition">Admin Portal Login</a></li>
                    </ul>
                </div>

                <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-3">
                    <h2 class="font-bold text-gray-950 text-sm uppercase tracking-wider text-red-600">Vehicle Classes</h2>
                    <ul class="space-y-2 text-sm text-gray-700">
                        @forelse($categories as $category)
                            <li>
                                <a href="{{ route('catalog.index', ['category' => $category]) }}" class="hover:text-red-600 transition">
                                    {{ $category }}
                                </a>
                            </li>
                        @empty
                            <li class="text-gray-400">No vehicle classes listed yet.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-3">
                    <h2 class="font-bold text-gray-950 text-sm uppercase tracking-wider text-red-600">Policies &amp; Legal</h2>
                    <ul class="space-y-2 text-sm text-gray-700">
                        <li><a href="{{ route('pages.terms') }}" class="hover:text-red-600 transition">Terms of Agreement</a></li>
                        <li><a href="{{ route('pages.privacy') }}" class="hover:text-red-600 transition">Data Privacy Policy</a></li>
                        <li><a href="{{ route('pages.cookies') }}" class="hover:text-red-600 transition">Cookies Policy</a></li>
                        <li><a href="{{ route('pages.sitemap') }}" class="hover:text-red-600 transition">Site Map</a></li>
                    </ul>
                </div>
            </div>

            @if($vehicles->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
                    <h2 class="font-bold text-gray-950 text-sm uppercase tracking-wider text-red-600">Fleet Units ({{ $vehicles->count() }})</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
                        @foreach($vehicles as $vehicle)
                            <a href="{{ route('catalog.show', $vehicle) }}" class="flex items-center justify-between gap-2 p-3 rounded-xl border border-gray-200 hover:border-red-300 hover:bg-red-50/30 transition">
                                <div>
                                    <div class="font-semibold text-gray-950">{{ $vehicle->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $vehicle->category }} &bull; {{ $vehicle->fuel_type }}</div>
                                </div>
                                <span class="text-xs font-bold text-red-600 shrink-0">₱{{ number_format((float) $vehicle->daily_rate, 0) }}/d</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

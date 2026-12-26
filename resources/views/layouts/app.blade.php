<!DOCTYPE html>
<html lang="en">
@php
    $metaTitle = trim($__env->yieldContent('title')) ?: 'Kalix Car Rental Palawan — Affordable Cars, SUVs & Vans in Puerto Princesa';
    $metaDescription = trim($__env->yieldContent('meta_description'))
        ?: 'Affordable, clean self-drive and chauffeur-driven cars, SUVs, vans, pickups, and motorcycles for rent in Puerto Princesa and Palawan.';
    $metaKeywords = trim($__env->yieldContent('meta_keywords'))
        ?: 'Kalix Car Rental Palawan, car rental Puerto Princesa, Palawan car rental, self drive car rental Puerto Princesa, van rental Palawan, SUV rental Palawan, motorcycle rental Puerto Princesa, El Nido car rental';
    $metaImage = trim($__env->yieldContent('meta_image')) ?: asset('images/kalix-logo.jpg');
    $metaImageAlt = trim($__env->yieldContent('meta_image_alt')) ?: $metaTitle;
    $canonicalUrl = trim($__env->yieldContent('canonical')) ?: url()->current();
    $metaRobots = trim($__env->yieldContent('meta_robots')) ?: 'index, follow';
    $ogType = trim($__env->yieldContent('og_type')) ?: 'website';
@endphp
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="keywords" content="{{ $metaKeywords }}">
    <meta name="robots" content="{{ $metaRobots }}">
    <meta name="author" content="KLX Affordable Cars for Rent – Palawan">
    <meta name="geo.region" content="PH-PLW">
    <meta name="geo.placename" content="Puerto Princesa City, Palawan">
    <meta name="theme-color" content="#DC2626">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="sitemap" type="application/xml" title="Sitemap" href="{{ route('sitemap.xml') }}">

    {{-- Open Graph / Meta Link Preview --}}
    <meta property="og:site_name" content="Kalix Car Rental Palawan">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $metaImage }}">
    <meta property="og:image:alt" content="{{ $metaImageAlt }}">
    <meta property="og:locale" content="en_PH">

    {{-- Twitter / X Link Preview --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $metaImage }}">
    <meta name="twitter:image:alt" content="{{ $metaImageAlt }}">

    <link rel="icon" type="image/jpeg" href="{{ asset('images/kalix-icon.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/kalix-icon.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('structured_data')
</head>
<body class="min-h-screen flex flex-col bg-white text-gray-900">
    @auth
        @if(\App\Models\SiteSetting::current()->maintenance_mode)
            <div class="bg-red-600 text-white text-xs px-4 py-2 flex flex-wrap items-center justify-center gap-3 text-center">
                <span><strong>Admin Preview Mode:</strong> Maintenance Break is ON — public visitors see the Maintenance screen.</span>
                <a href="{{ url('/?preview=0') }}" class="underline font-bold">View Maintenance Screen</a>
                <a href="{{ route('admin.dashboard') }}" class="px-2.5 py-0.5 rounded bg-black/80 text-white font-bold">Admin Dashboard &rarr;</a>
            </div>
        @endif
    @endauth
    {{-- Top Info Bar --}}
    <div class="bg-[#0A0A0A] text-gray-300 text-xs border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <span class="flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>
                    Foton Tagburos, Puerto Princesa, Palawan
                </span>
            </div>
            <div class="flex items-center gap-4">
                <span>SMS / Viber / WhatsApp: <strong class="text-white">0907-883-8861</strong></span>
                <a href="{{ route('admin.login') }}" class="hidden sm:inline text-gray-400 hover:text-white transition">Admin</a>
            </div>
        </div>
    </div>

    {{-- Main Navbar --}}
    <header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0">
                <img src="{{ asset('images/kalix-icon.jpg') }}" alt="Kalix Car Rental" class="w-10 h-10 rounded-full object-cover border border-red-600/30">
                <div class="leading-tight">
                    <span class="block text-lg font-black tracking-tight text-gray-950">KALIX</span>
                    <span class="block text-[10px] font-bold tracking-widest uppercase text-red-600">Car Rental Palawan</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm font-medium">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'text-red-600 font-semibold' : 'text-gray-600 hover:text-gray-950' }} transition">Home</a>
                <a href="{{ route('catalog.index') }}" class="{{ request()->routeIs('catalog.*') ? 'text-red-600 font-semibold' : 'text-gray-600 hover:text-gray-950' }} transition">Browse vehicles</a>
                <a href="{{ route('home') }}#how-it-works" class="text-gray-600 hover:text-gray-950 transition">How it works</a>
                <a href="{{ route('inquiry.create') }}" class="{{ request()->routeIs('inquiry.*') ? 'text-red-600 font-semibold' : 'text-gray-600 hover:text-gray-950' }} transition">Contact / Inquiry</a>
            </nav>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('catalog.index') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold shadow-sm transition">
                    Book now
                </a>
                <button type="button" @click="mobileOpen = !mobileOpen" aria-label="Toggle menu" class="md:hidden p-2 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-100 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path x-show="!mobileOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        <path x-show="mobileOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Menu --}}
        <div x-show="mobileOpen" x-transition class="md:hidden border-t border-gray-200 bg-white px-4 py-3 space-y-1 text-sm font-medium">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('home') ? 'bg-red-50 text-red-600 font-semibold' : 'text-gray-700' }}">Home</a>
            <a href="{{ route('catalog.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('catalog.*') ? 'bg-red-50 text-red-600 font-semibold' : 'text-gray-700' }}">Browse vehicles</a>
            <a href="{{ route('home') }}#how-it-works" @click="mobileOpen = false" class="block px-3 py-2 rounded-lg text-gray-700">How it works</a>
            <a href="{{ route('inquiry.create') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('inquiry.*') ? 'bg-red-50 text-red-600 font-semibold' : 'text-gray-700' }}">Contact / Inquiry</a>
            <a href="{{ route('admin.login') }}" class="block px-3 py-2 rounded-lg text-gray-500">Admin Portal</a>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Dark Footer --}}
    <footer class="bg-[#0A0A0A] text-gray-400 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-5 gap-8">
            <div class="md:col-span-2 space-y-4">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/kalix-icon.jpg') }}" alt="Kalix Car Rental" class="w-11 h-11 rounded-full object-cover border border-red-600">
                    <div>
                        <div class="text-white font-black text-lg tracking-tight">KALIX</div>
                        <div class="text-xs text-red-500 font-semibold uppercase tracking-wider">Affordable Cars for Rent – Palawan</div>
                    </div>
                </div>
                <p class="text-sm text-gray-400 max-w-md leading-relaxed">
                    Drive more. Explore more. Reliable, well-maintained self-drive and chauffeur-driven vehicles for Puerto Princesa, Sabang, San Vicente, and El Nido trips.
                </p>
            </div>

            <div>
                <h3 class="text-white font-semibold text-sm mb-3">Quick Links</h3>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('home') }}" class="hover:text-white transition">Home</a></li>
                    <li><a href="{{ route('catalog.index') }}" class="hover:text-white transition">Browse Vehicles</a></li>
                    <li><a href="{{ route('inquiry.create') }}" class="hover:text-white transition">Send an Inquiry</a></li>
                    <li><a href="{{ route('admin.login') }}" class="hover:text-white transition">Admin Portal</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-white font-semibold text-sm mb-3">Legal &amp; Info</h3>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('pages.terms') }}" class="hover:text-white transition">Terms of Agreement</a></li>
                    <li><a href="{{ route('pages.privacy') }}" class="hover:text-white transition">Data Privacy Policy</a></li>
                    <li><a href="{{ route('pages.cookies') }}" class="hover:text-white transition">Cookies Policy</a></li>
                    <li><a href="{{ route('pages.sitemap') }}" class="hover:text-white transition">Site Map</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-white font-semibold text-sm mb-3">Contact Us</h3>
                <ul class="space-y-2 text-sm">
                    <li>Foton Tagburos, Puerto Princesa City, Palawan</li>
                    <li>SMS / Viber / WhatsApp: <span class="text-white font-medium">0907-883-8861</span></li>
                    <li>Open Daily: 6:00 AM – 9:00 PM</li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10 py-5 px-4 text-center text-xs text-gray-500">
            &copy; {{ date('Y') }} KLX Affordable Cars for Rent – Palawan. All rights reserved.
        </div>
    </footer>

    {{-- Cookie Notice Banner --}}
    <div x-data="{ showCookie: !localStorage.getItem('kalix_cookie_consent') }"
         x-show="showCookie"
         x-cloak
         class="fixed bottom-4 inset-x-4 sm:left-auto sm:right-6 sm:max-w-md z-50 bg-[#0A0A0A] text-gray-200 border border-white/15 rounded-2xl p-4 shadow-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
        <p class="leading-relaxed">
            We use essential cookies to keep your booking session secure.
            <a href="{{ route('pages.cookies') }}" class="text-red-400 hover:underline font-semibold">Cookies Policy</a>
        </p>
        <button type="button"
                @click="localStorage.setItem('kalix_cookie_consent', '1'); showCookie = false"
                class="px-3.5 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white font-semibold shrink-0 cursor-pointer transition">
            Got it
        </button>
    </div>
</body>
</html>

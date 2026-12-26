<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0A0A0A">
    <title>{{ $siteSettings->maintenance_title ?: 'Maintenance Break' }} — Kalix Car Rental Palawan</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/kalix-icon.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#0A0A0A] text-white flex flex-col justify-between">
    @auth
        <div class="bg-red-600 text-white text-xs px-4 py-2.5 flex flex-wrap items-center justify-center gap-3 text-center">
            <span class="font-bold">Admin View:</span>
            <span>Maintenance Break is currently <strong>ACTIVE</strong> — this is what public visitors see.</span>
            <div class="inline-flex items-center gap-2">
                <a href="{{ url('/?preview=1') }}" class="px-2.5 py-1 rounded bg-white text-red-700 font-bold hover:bg-red-50 transition">
                    Preview Live Site
                </a>
                <a href="{{ route('admin.dashboard') }}" class="px-2.5 py-1 rounded bg-black/80 text-white font-bold hover:bg-black transition">
                    Admin Dashboard &rarr;
                </a>
            </div>
        </div>
    @endauth

    <main class="flex-1 flex items-center justify-center px-4 py-12">
        <div class="max-w-xl w-full bg-[#141414] border border-white/10 rounded-3xl p-7 sm:p-10 shadow-2xl text-center space-y-6">
            <div class="flex flex-col items-center gap-3">
                <img src="{{ asset('images/kalix-icon.jpg') }}" alt="Kalix Car Rental Palawan" class="w-16 h-16 rounded-full object-cover border-2 border-red-600 shadow-lg">
                <div>
                    <div class="text-xl font-black tracking-tight text-white">KALIX</div>
                    <div class="text-[11px] font-bold uppercase tracking-widest text-red-500">Affordable Cars for Rent – Palawan</div>
                </div>
            </div>

            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-red-600/15 border border-red-500/30 text-red-400 text-xs font-bold uppercase tracking-wider">
                <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                Scheduled Maintenance Break
            </div>

            <div class="space-y-3">
                <h1 class="text-2xl sm:text-3xl font-black text-white leading-tight">
                    {{ $siteSettings->maintenance_title ?: \App\Models\SiteSetting::DEFAULT_TITLE }}
                </h1>
                <p class="text-sm sm:text-base text-gray-300 leading-relaxed whitespace-pre-line">
                    {{ $siteSettings->maintenance_message ?: \App\Models\SiteSetting::DEFAULT_MESSAGE }}
                </p>
            </div>

            @if($siteSettings->maintenance_eta)
                <div class="inline-block rounded-xl bg-white/5 border border-white/10 px-4 py-2 text-xs text-gray-200">
                    Expected return: <strong class="text-white">{{ $siteSettings->maintenance_eta }}</strong>
                </div>
            @endif

            <div class="rounded-2xl bg-black/50 border border-white/10 p-5 text-left space-y-2.5 text-xs sm:text-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-red-500">Need a Ride Right Now?</div>
                <div class="text-gray-300">
                    Our team at <strong class="text-white">Foton Tagburos, Puerto Princesa City, Palawan</strong> is still open daily (6:00 AM – 9:00 PM) for direct bookings &amp; inquiries:
                </div>
                <div class="pt-1 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-gray-400 text-xs block">Call / SMS / Viber / WhatsApp</span>
                        <a href="tel:09078838861" class="text-lg font-black text-white hover:text-red-400 transition">0907-883-8861</a>
                    </div>
                    <a href="tel:09078838861" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition">
                        Call / Message Us
                    </a>
                </div>
            </div>
        </div>
    </main>

    <footer class="py-5 px-4 text-center text-xs text-gray-500 flex items-center justify-center gap-3">
        <span>&copy; {{ date('Y') }} KLX Affordable Cars for Rent – Palawan.</span>
        <span>&bull;</span>
        <a href="{{ route('admin.login') }}" class="text-gray-500 hover:text-gray-300 transition">Admin</a>
    </footer>
</body>
</html>

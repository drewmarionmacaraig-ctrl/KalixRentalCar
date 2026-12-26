@extends('layouts.app')

@section('title', 'Reservation Received — ' . $booking->booking_code)
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <x-booking-stepper :currentStep="4" />

    <div class="bg-[#F8F9FA] py-12">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-8 bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 space-y-6">
                    @php
                        $latestPayment = $booking->payments->sortByDesc('id')->first();
                        $isPendingPayment = $booking->status === 'pending_payment';
                        $isCancelled = $booking->status === 'cancelled';
                    @endphp

                    <div class="flex items-start gap-4">
                        @if($isPendingPayment)
                            <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-xl font-black shrink-0">
                                !
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <h1 class="text-2xl font-black text-gray-950">Payment proof required</h1>
                                    <x-status-badge :status="$booking->status" />
                                </div>
                                <p class="text-sm text-gray-600 mt-1">
                                    Booking <strong class="text-gray-950">{{ $booking->booking_code }}</strong> is saved, but still awaiting your {{ ! $booking->contract_accepted_at ? 'signed rental agreement and ' : '' }}payment proof to lock in your unit.
                                </p>
                            </div>
                        @elseif($isCancelled)
                            <div class="w-12 h-12 rounded-full bg-red-100 text-red-700 flex items-center justify-center text-xl font-black shrink-0">
                                &times;
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <h1 class="text-2xl font-black text-gray-950">Booking cancelled</h1>
                                    <x-status-badge :status="$booking->status" />
                                </div>
                                <p class="text-sm text-gray-600 mt-1">
                                    Booking <strong class="text-gray-950">{{ $booking->booking_code }}</strong> has been cancelled. Contact us at <strong>0907-883-8861</strong> if you need assistance.
                                </p>
                            </div>
                        @else
                            <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-black shrink-0">
                                &#10003;
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <h1 class="text-2xl font-black text-gray-950">
                                        {{ in_array($booking->status, ['confirmed', 'rented', 'completed']) ? 'Booking confirmed' : 'Reservation received' }}
                                    </h1>
                                    <x-status-badge :status="$booking->status" />
                                </div>
                                <p class="text-sm text-gray-600 mt-1">
                                    @if($booking->status === 'payment_submitted')
                                        We've received your payment proof for booking <strong class="text-gray-950">{{ $booking->booking_code }}</strong>.
                                    @else
                                        Your reservation <strong class="text-gray-950">{{ $booking->booking_code }}</strong> is {{ strtolower($booking->status_label) }}.
                                    @endif
                                </p>
                            </div>
                        @endif
                    </div>

                    @if($latestPayment?->status === 'rejected')
                        <div class="rounded-xl bg-amber-50 border border-amber-300 p-4 text-xs sm:text-sm text-amber-900 space-y-1">
                            <div class="font-bold">Payment proof rejected:</div>
                            <div>{{ $latestPayment->rejection_reason ?: 'Please upload a valid payment receipt and double-check the reference number.' }}</div>
                        </div>
                    @endif

                    @if($isPendingPayment)
                        <a href="{{ $booking->contract_accepted_at ? route('booking.payment', $booking) : route('booking.contract', $booking) }}"
                           class="block w-full py-3.5 px-5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-center font-semibold text-sm shadow-sm transition">
                            {{ $booking->contract_accepted_at ? 'Upload Payment Proof Now →' : 'Sign Rental Agreement & Pay →' }}
                        </a>
                    @endif

                    <div class="bg-red-50 border border-red-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-semibold text-red-700 uppercase">Booking Reference Code</div>
                            <div class="text-xl font-black text-red-700 tracking-wide">{{ $booking->booking_code }}</div>
                            @if(session('auto_download_contract'))
                                <div class="text-[11px] font-medium text-emerald-700 mt-1">
                                    &#10003; Downloading your signed Rental Agreement PDF automatically...
                                </div>
                            @endif
                        </div>
                        <a id="kalix-contract-download-btn"
                           href="{{ route('booking.contract.pdf', $booking) }}"
                           download="KLX-Contract-{{ $booking->booking_code }}.pdf"
                           class="px-4 py-2.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition">
                            Download Contract PDF
                        </a>
                    </div>

                    @if(session('auto_download_contract'))
                        <script>
                            window.addEventListener('DOMContentLoaded', function () {
                                setTimeout(function () {
                                    var link = document.getElementById('kalix-contract-download-btn');
                                    if (link) {
                                        link.click();
                                    }
                                }, 400);
                            });
                        </script>
                    @endif

                    @if($latestPayment)
                        <div class="rounded-xl border border-gray-200 bg-[#F8F9FA] p-4 text-xs text-gray-700 space-y-1.5">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Payment Details Submitted</div>
                            @if($latestPayment->sent_from_summary)
                                <div>Sent From: <strong class="text-gray-950">{{ $latestPayment->sent_from_summary }}</strong></div>
                            @endif
                            <div>Sent To: <strong class="text-gray-950">{{ $latestPayment->payment_method_label }}@if($latestPayment->sent_to_details) ({{ $latestPayment->sent_to_details }})@endif</strong></div>
                            <div>Amount Sent: <strong class="text-gray-950">₱{{ number_format((float) $latestPayment->amount, 2) }}</strong> ({{ $latestPayment->payment_type === 'full' ? 'Full Payment' : 'Down Payment' }})</div>
                            <div>Reference No.: <strong class="text-gray-950">{{ $latestPayment->reference_number ?? 'N/A' }}</strong></div>
                        </div>
                    @endif

                    <div class="space-y-3 text-sm text-gray-700">
                        <h2 class="font-bold text-gray-950">What happens next?</h2>
                        <ol class="list-decimal pl-5 space-y-2 text-xs sm:text-sm">
                            <li>Our team at <strong>Foton Tagburos, Puerto Princesa</strong> will verify your payment proof shortly.</li>
                            <li>Once verified, your booking status will be updated to <strong>Confirmed</strong> and we'll message you via SMS/Viber/WhatsApp ({{ $booking->contact_no }}).</li>
                            <li>Bring your original <strong>Driver's License</strong> and <strong>Government ID</strong> upon vehicle release.</li>
                        </ol>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex flex-wrap gap-3">
                        <a href="{{ route('home') }}" class="px-5 py-2.5 rounded-xl bg-gray-950 hover:bg-gray-800 text-white text-sm font-semibold transition">
                            Back to Home
                        </a>
                        <a href="{{ route('catalog.index') }}" class="px-5 py-2.5 rounded-xl border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-semibold transition">
                            Browse more vehicles
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-4">
                    @include('booking.partials.summary', ['booking' => $booking])
                </div>
            </div>
        </div>
    </div>
@endsection

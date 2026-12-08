@extends('layouts.app')

@section('title', 'Terms of Agreement — Kalix Car Rental Palawan')
@section('meta_description', 'Read the Terms of Agreement, driver eligibility, payment rules, insurance liability, and return policy for KLX Affordable Cars for Rent – Palawan.')

@section('content')
    <div class="bg-[#F8F9FA] py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-red-600">Legal</span>
                <h1 class="text-3xl font-black text-gray-950 mt-1">Terms of Agreement</h1>
                <p class="text-sm text-gray-600 mt-1">KLX Affordable Cars for Rent – Palawan &bull; Foton Tagburos, Puerto Princesa</p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 space-y-6 text-sm text-gray-700 leading-relaxed">
                <section class="space-y-2">
                    <h2 class="font-bold text-red-700 text-base">1. Reservation &amp; Payment</h2>
                    <ul class="list-disc pl-5 space-y-1.5">
                        <li>A reservation is confirmed only after the agreed down payment is received and verified by KLX. The down payment is <strong>non-refundable</strong>, subject to agreed booking terms and applicable law.</li>
                        <li>The remaining balance must be settled on or before the agreed pickup/release schedule. Accepted methods include GCash, PalawanPay, bank transfer, and credit card. Credit card transactions carry a <strong>6% bank/processing charge</strong>.</li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="font-bold text-red-700 text-base">2. Eligibility &amp; Authorized Drivers</h2>
                    <ul class="list-disc pl-5 space-y-1.5">
                        <li>The renter and any authorized driver must present a valid Driver's License and Government ID prior to vehicle release.</li>
                        <li>Only drivers disclosed to and accepted by KLX in the Car Rental Agreement may operate the vehicle. The renter remains fully responsible for the acts or omissions of any authorized driver.</li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="font-bold text-red-700 text-base">3. Vehicle Condition, Delivery &amp; Return</h2>
                    <ul class="list-disc pl-5 space-y-1.5">
                        <li>The renter must inspect the vehicle upon release using the Vehicle Release / Return Checklist and return the unit in substantially the same condition, subject to normal wear and tear.</li>
                        <li>Delivery and pickup fees are separate from the daily rental rate unless expressly included in the booking.</li>
                        <li>Return the vehicle at the agreed date, time, location, fuel level, and cleanliness condition.</li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="font-bold text-red-700 text-base">4. Renter Responsibilities &amp; Prohibited Use</h2>
                    <ul class="list-disc pl-5 space-y-1.5">
                        <li>Operate the vehicle lawfully, with reasonable care, and only within the agreed Palawan route/intended use.</li>
                        <li>Do not sub-rent, lend, sell, alter, race, or permit any unauthorized person to drive the vehicle.</li>
                        <li>Traffic violations, parking fees, tolls, impound fees, and other renter-caused charges during the rental period are the renter's sole responsibility.</li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="font-bold text-red-700 text-base">5. Damage, Accidents &amp; Optional Premium Insurance</h2>
                    <ul class="list-disc pl-5 space-y-1.5">
                        <li>Report any accident, breakdown, or new damage to KLX immediately (SMS / Viber / WhatsApp: <strong>0907-883-8861</strong>). Do not admit liability, abandon the unit, or authorize major repairs without contacting KLX first unless required for emergency safety.</li>
                        <li><strong>Without Optional Premium Insurance:</strong> If damage results from negligence, misuse, reckless driving, unauthorized use, or breach of agreement, the renter pays actual repair or replacement costs (including towing, parts, labor, and assessment) plus <strong>100% of the agreed daily rental rate</strong> for each day the vehicle is unavailable during repairs.</li>
                        <li><strong>With Optional Premium Insurance:</strong> Provides accident coverage of up to <strong>₱200,000</strong> (depending on vehicle passenger capacity and policy terms). Participation fees and applicable deductibles remain the renter's responsibility, and <strong>20% of the daily rental rate</strong> applies for each affected day the unit cannot operate due to a covered accident.</li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="font-bold text-red-700 text-base">6. Extensions, Changes &amp; Cancellations</h2>
                    <ul class="list-disc pl-5 space-y-1.5">
                        <li>Rental extensions require KLX approval <strong>before</strong> the original return time and are subject to vehicle availability and applicable daily extension rates.</li>
                        <li>Changes to dates, vehicle unit, or pickup location are subject to availability and KLX approval.</li>
                    </ul>
                </section>

                <div class="pt-4 border-t border-gray-200 flex flex-wrap items-center justify-between gap-3 text-xs text-gray-500">
                    <span>Questions? Contact us at <strong>0907-883-8861</strong></span>
                    <a href="{{ route('inquiry.create') }}" class="font-semibold text-red-600 hover:underline">Send an inquiry &rarr;</a>
                </div>
            </div>
        </div>
    </div>
@endsection

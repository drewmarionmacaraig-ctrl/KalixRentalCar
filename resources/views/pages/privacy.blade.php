@extends('layouts.app')

@section('title', 'Data Privacy Policy — Kalix Car Rental Palawan')
@section('meta_description', 'Learn how KLX Affordable Cars for Rent – Palawan collects, secures, and handles renter IDs, licenses, and booking details.')

@section('content')
    <div class="bg-[#F8F9FA] py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-red-600">Privacy</span>
                <h1 class="text-3xl font-black text-gray-950 mt-1">Data Privacy Policy</h1>
                <p class="text-sm text-gray-600 mt-1">In compliance with the Philippine Data Privacy Act of 2012 (Republic Act No. 10173).</p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 space-y-6 text-sm text-gray-700 leading-relaxed">
                <section class="space-y-2">
                    <h2 class="font-bold text-gray-950 text-base">1. Information We Collect</h2>
                    <p>When you submit an inquiry or book a vehicle with <strong>KLX Affordable Cars for Rent – Palawan</strong>, we collect only the personal information necessary to verify your identity, prepare your Car Rental Agreement, and process your reservation:</p>
                    <ul class="list-disc pl-5 space-y-1">
                        <li>Full name, contact number (SMS/Viber/WhatsApp), and optional email address.</li>
                        <li>Driver's License number and photo, Government ID number and photo, and authorized driver details.</li>
                        <li>Trip schedule, pickup/return locations, intended route, digital contract signature, and payment proof screenshots/reference numbers.</li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="font-bold text-gray-950 text-base">2. How We Use Your Information</h2>
                    <ul class="list-disc pl-5 space-y-1">
                        <li>Verify renter and driver eligibility before vehicle handover.</li>
                        <li>Generate your Car Rental Agreement PDF and vehicle release/return checklists.</li>
                        <li>Verify down payment or full payment transfers and send booking updates.</li>
                        <li>Respond to inquiries, process rental extensions, and fulfill legal or insurance reporting obligations in case of accidents or traffic violations.</li>
                    </ul>
                </section>

                <section class="space-y-2">
                    <h2 class="font-bold text-gray-950 text-base">3. Storage, Security &amp; Retention</h2>
                    <p>Your booking records, uploaded ID photos, and payment proofs are stored securely and accessed only by authorized KLX administrators. We do not sell, rent, or trade your personal information to third parties. Data is retained only as long as necessary for active rentals, accounting, dispute resolution, or compliance with Philippine laws.</p>
                </section>

                <section class="space-y-2">
                    <h2 class="font-bold text-gray-950 text-base">4. Your Rights Under RA 10173</h2>
                    <p>You have the right to be informed, access your personal data, request correction of inaccurate information, or request deletion/blocking of data once legal and contractual obligations are settled.</p>
                </section>

                <div class="pt-4 border-t border-gray-200 flex flex-wrap items-center justify-between gap-3 text-xs text-gray-500">
                    <span>Privacy inquiries: <strong>Foton Tagburos, Puerto Princesa</strong> &bull; <strong>0907-883-8861</strong></span>
                    <a href="{{ route('inquiry.create') }}" class="font-semibold text-red-600 hover:underline">Contact us &rarr;</a>
                </div>
            </div>
        </div>
    </div>
@endsection

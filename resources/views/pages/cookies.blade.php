@extends('layouts.app')

@section('title', 'Cookies Policy — Kalix Car Rental Palawan')
@section('meta_description', 'Information about essential session and CSRF cookies used on Kalix Car Rental Palawan.')

@section('content')
    <div class="bg-[#F8F9FA] py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-red-600">Cookies</span>
                <h1 class="text-3xl font-black text-gray-950 mt-1">Cookies Policy</h1>
                <p class="text-sm text-gray-600 mt-1">How Kalix Car Rental Palawan uses essential browser cookies and local storage.</p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 space-y-6 text-sm text-gray-700 leading-relaxed">
                <section class="space-y-2">
                    <h2 class="font-bold text-gray-950 text-base">1. What Are Cookies?</h2>
                    <p>Cookies are small text files stored in your browser when you visit a website. They help keep your reservation session active and protect forms from unauthorized submissions.</p>
                </section>

                <section class="space-y-2">
                    <h2 class="font-bold text-gray-950 text-base">2. Cookies We Use</h2>
                    <div class="overflow-x-auto border border-gray-200 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#F8F9FA] border-b border-gray-200 text-gray-600">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Cookie / Storage</th>
                                    <th class="px-4 py-3 font-semibold">Purpose</th>
                                    <th class="px-4 py-3 font-semibold">Type</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-gray-900">Session Cookie</td>
                                    <td class="px-4 py-3">Maintains your multi-step booking flow, validation messages, and admin login state.</td>
                                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">Essential</span></td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-gray-900">XSRF-TOKEN</td>
                                    <td class="px-4 py-3">Protects checkout, contract acceptance, payment upload, and inquiry forms against CSRF attacks.</td>
                                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">Security</span></td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-gray-900">kalix_cookie_consent</td>
                                    <td class="px-4 py-3">Remembers that you dismissed or accepted the cookie notice banner.</td>
                                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 font-semibold">Preference</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="space-y-2">
                    <h2 class="font-bold text-gray-950 text-base">3. Managing Cookies</h2>
                    <p>You can clear or block cookies at any time in your browser settings. Please note that disabling essential session or security cookies may prevent online booking forms from submitting properly.</p>
                </section>
            </div>
        </div>
    </div>
@endsection

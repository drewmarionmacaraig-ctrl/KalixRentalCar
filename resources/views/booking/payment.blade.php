@extends('layouts.app')

@section('title', 'Payment — ' . $booking->booking_code)
@section('meta_robots', 'noindex, nofollow')

@section('content')
    <x-booking-stepper :currentStep="3" />

    @php
        $initialMethod = old('payment_method', $booking->payment_method);
        $validCodes = $paymentMethods->pluck('code')->all();
        if ($settings->credit_card_enabled) {
            $validCodes[] = 'credit_card';
        }
        if (! in_array($initialMethod, $validCodes, true) && ! empty($validCodes)) {
            $initialMethod = $validCodes[0];
        }
        $subtotalBeforeFee = round((float) $booking->base_amount + (float) $booking->addons_amount, 2);
    @endphp

    <div class="bg-[#F8F9FA] py-10"
         x-data="{
             paymentMethod: @js($initialMethod),
             senderMethod: @js(old('sender_method', '')),
             showQrModal: false,
             subtotalBeforeFee: {{ $subtotalBeforeFee }},
             paymentOption: @js($booking->payment_option),
             dpType: @js($settings->down_payment_type),
             dpPercent: {{ (float) $settings->down_payment_percentage }},
             dpFixed: {{ (float) $settings->down_payment_fixed_amount }},
             ccFeePercent: {{ (float) $settings->credit_card_fee_percentage }},
             ccEnabled: {{ $settings->credit_card_enabled ? 'true' : 'false' }},
             methods: @js($paymentMethods->keyBy('code')->map(fn($pm) => [
                 'code' => $pm->code,
                 'name' => $pm->name,
                 'account_name' => $pm->account_name,
                 'account_number' => $pm->account_number,
                 'instructions' => $pm->instructions,
                 'qr_url' => $pm->qr_url,
             ])),
             get activeMethod() {
                 return this.methods[this.paymentMethod] || null;
             },
             get processingFee() {
                 if (this.paymentMethod !== 'credit_card' || !this.ccEnabled) return 0;
                 return Math.round(this.subtotalBeforeFee * (this.ccFeePercent / 100) * 100) / 100;
             },
             get totalAmount() {
                 return Math.round((this.subtotalBeforeFee + this.processingFee) * 100) / 100;
             },
             get downPaymentAmount() {
                 if (this.dpType === 'fixed') return Math.min(this.totalAmount, this.dpFixed);
                 return Math.round(this.totalAmount * (this.dpPercent / 100) * 100) / 100;
             },
             get amountDueNow() {
                 return this.paymentOption === 'full' ? this.totalAmount : this.downPaymentAmount;
             },
             get remainingBalance() {
                 return Math.max(0, Math.round((this.totalAmount - this.amountDueNow) * 100) / 100);
             },
             formatMoney(val) {
                 return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
             }
         }">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-6">
                <h1 class="text-2xl sm:text-3xl font-black text-gray-950">Pay your {{ $booking->payment_option === 'full' ? 'full rental' : 'down payment' }}</h1>
                <p class="text-sm text-gray-600 mt-1">
                    Send <strong class="text-gray-950">₱<span x-text="formatMoney(amountDueNow)">{{ number_format($booking->amount_due_now, 2) }}</span></strong> using your preferred payment method below and upload your receipt.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-8">
                    <form action="{{ route('booking.payment.submit', $booking) }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 space-y-6">
                        @csrf

                        @if($rejectedPayment = $booking->payments->where('status', 'rejected')->first())
                            <div class="rounded-xl bg-amber-50 border border-amber-300 p-4 text-xs sm:text-sm text-amber-900 space-y-1">
                                <div class="font-bold">Your previous payment proof was rejected:</div>
                                <div>{{ $rejectedPayment->rejection_reason ?: 'Please upload a clearer screenshot and verify the reference number.' }}</div>
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
                                <ul class="list-disc pl-5 space-y-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- 1. Switch / Choose Payment Method on Step 3 --}}
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">
                                1. Choose KLX Account to Pay (Switch anytime)
                            </label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                @foreach($paymentMethods as $pm)
                                    <label class="p-3 rounded-xl border-2 text-center cursor-pointer transition text-xs font-bold"
                                           :class="paymentMethod === '{{ $pm->code }}' ? 'border-red-600 bg-red-50/40 text-red-700' : 'border-gray-200 text-gray-700 hover:border-gray-300'">
                                        <input type="radio" name="payment_method" value="{{ $pm->code }}" x-model="paymentMethod" class="sr-only">
                                        {{ $pm->name }}
                                    </label>
                                @endforeach
                                @if($settings->credit_card_enabled)
                                    <label class="p-3 rounded-xl border-2 text-center cursor-pointer transition text-xs font-bold"
                                           :class="paymentMethod === 'credit_card' ? 'border-red-600 bg-red-50/40 text-red-700' : 'border-gray-200 text-gray-700 hover:border-gray-300'">
                                        <input type="radio" name="payment_method" value="credit_card" x-model="paymentMethod" class="sr-only">
                                        Credit Card (+{{ number_format((float) $settings->credit_card_fee_percentage, 0) }}%)
                                    </label>
                                @endif
                            </div>
                        </div>

                        {{-- Payment Instructions & Click-to-Enlarge QR Holder Box --}}
                        <div class="bg-[#F8F9FA] rounded-xl border border-gray-200 p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-5">
                            <div class="space-y-1.5">
                                <span class="text-xs font-bold uppercase tracking-wider text-red-600"
                                      x-text="paymentMethod === 'credit_card' ? 'CREDIT CARD' : (activeMethod ? activeMethod.name : paymentMethod.toUpperCase())">
                                    {{ $method?->name ?? strtoupper(str_replace('_', ' ', $booking->payment_method)) }}
                                </span>

                                <template x-if="paymentMethod === 'credit_card'">
                                    <div class="space-y-1">
                                        <div class="text-sm font-bold text-gray-950">Credit Card Payment (includes {{ number_format((float) $settings->credit_card_fee_percentage, 0) }}% processing fee)</div>
                                        <div class="text-xs text-gray-600">Upload your POS terminal slip or payment confirmation screenshot, or switch to GCash / PalawanPay / Bank Transfer above for instant QR/transfer with 0% card fee.</div>
                                    </div>
                                </template>

                                <template x-if="paymentMethod !== 'credit_card' && activeMethod">
                                    <div class="space-y-1">
                                        <div class="text-sm font-bold text-gray-950" x-show="activeMethod.account_name" x-text="activeMethod.account_name"></div>
                                        <div class="text-lg font-black text-gray-950" x-show="activeMethod.account_number" x-text="activeMethod.account_number"></div>
                                        <div class="text-xs text-gray-600" x-show="activeMethod.instructions" x-text="activeMethod.instructions"></div>
                                    </div>
                                </template>

                                <div class="text-xs text-gray-500 pt-1">
                                    Amount to send:
                                    <strong class="text-red-600 text-sm">₱<span x-text="formatMoney(amountDueNow)">{{ number_format($booking->amount_due_now, 2) }}</span></strong>
                                </div>
                            </div>

                            {{-- QR Code Image Holder --}}
                            <div class="flex flex-col items-center shrink-0">
                                <template x-if="activeMethod && activeMethod.qr_url">
                                    <div>
                                        <button type="button"
                                                @click="showQrModal = true"
                                                title="Click to enlarge QR code"
                                                class="group relative w-36 h-36 rounded-xl border border-gray-200 hover:border-red-500 bg-white p-2 flex items-center justify-center cursor-pointer transition shadow-sm">
                                            <img :src="activeMethod.qr_url" :alt="activeMethod.name + ' QR Code'" class="w-full h-full object-contain rounded-lg">
                                            <span class="absolute inset-x-2 bottom-2 rounded-md bg-black/75 text-white text-[10px] font-semibold py-0.5 px-1.5 group-hover:bg-red-600 transition">
                                                Tap to enlarge
                                            </span>
                                        </button>

                                        {{-- Fullscreen QR Lightbox Modal --}}
                                        <div x-show="showQrModal"
                                             x-cloak
                                             @keydown.escape.window="showQrModal = false"
                                             @click.self="showQrModal = false"
                                             style="background-color: rgba(0, 0, 0, 0.78);"
                                             class="fixed inset-0 z-50 flex items-center justify-center p-4">
                                            <div class="relative bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-4">
                                                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                                                    <div>
                                                        <div class="text-xs font-bold uppercase tracking-wider text-red-600" x-text="activeMethod.name"></div>
                                                        <div class="text-sm font-bold text-gray-950" x-show="activeMethod.account_name" x-text="activeMethod.account_name"></div>
                                                        <div class="text-xs font-semibold text-gray-600" x-show="activeMethod.account_number" x-text="activeMethod.account_number"></div>
                                                    </div>
                                                    <button type="button"
                                                            @click="showQrModal = false"
                                                            class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-700 flex items-center justify-center font-bold cursor-pointer">
                                                        &times;
                                                    </button>
                                                </div>

                                                <div class="bg-[#F8F9FA] rounded-xl p-3 flex items-center justify-center">
                                                    <img :src="activeMethod.qr_url" :alt="activeMethod.name + ' QR Code'" style="max-height: 70vh;" class="w-auto object-contain rounded-lg">
                                                </div>

                                                <div class="flex items-center justify-between gap-3 pt-1">
                                                    <div class="text-xs text-gray-600">
                                                        Amount: <strong class="text-red-600 text-sm">₱<span x-text="formatMoney(amountDueNow)"></span></strong>
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <a :href="activeMethod.qr_url" download class="px-3.5 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition">
                                                            Download QR
                                                        </a>
                                                        <button type="button" @click="showQrModal = false" class="px-3.5 py-2 rounded-lg border border-gray-300 text-gray-700 text-xs font-semibold cursor-pointer">
                                                            Close
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="!activeMethod || !activeMethod.qr_url">
                                    <div class="w-36 h-36 rounded-xl border border-gray-200 bg-white p-2 flex flex-col items-center justify-center">
                                        <svg class="w-10 h-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.5 14.625h2.25v2.25H13.5v-2.25zm4.5 0h2.25v2.25H18v-2.25zm-4.5 4.5h2.25v2.25H13.5v-2.25zm4.5-2.25h2.25v4.5H18v-4.5z"/>
                                        </svg>
                                        <span class="text-[10px] font-semibold text-gray-400 text-center mt-1.5" x-text="paymentMethod === 'credit_card' ? 'Card / POS' : 'Bank Transfer'"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- 2. Sent From (Customer's Bank / E-Wallet / Card) --}}
                        <div class="space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">2. Sent From (Your Bank / E-Wallet / Card) *</label>
                                    <input type="text"
                                           name="sender_method"
                                           x-model="senderMethod"
                                           required
                                           placeholder="e.g. GCash, Maya, BDO, BPI, Metrobank, Wise"
                                           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-red-600 focus:ring-red-600">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Sender Account Name (Optional)</label>
                                    <input type="text"
                                           name="sender_name"
                                           value="{{ old('sender_name', $booking->renter_name) }}"
                                           placeholder="Account holder name"
                                           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-red-600 focus:ring-red-600">
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] text-gray-400 mr-1">Quick select:</span>
                                @foreach(['GCash', 'PalawanPay', 'Maya', 'Metrobank', 'BDO', 'BPI', 'UnionBank', 'Wise', 'Credit / Debit Card'] as $chip)
                                    <button type="button"
                                            @click="senderMethod = @js($chip)"
                                            :class="senderMethod === @js($chip) ? 'bg-red-600 text-white border-red-600' : 'bg-gray-100 hover:bg-gray-200 text-gray-700 border-gray-200'"
                                            class="px-2.5 py-1 rounded-full border text-[11px] font-semibold cursor-pointer transition">
                                        {{ $chip }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- 3. Reference Number --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">3. Reference / Transaction Number *</label>
                            <input type="text" name="reference_number" value="{{ old('reference_number') }}" required placeholder="e.g. 9012 3456 7890" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-red-600 focus:ring-red-600">
                        </div>

                        {{-- 4. Payment Proof Screenshot --}}
                        <div x-data="{ proofPreview: '', proofName: '' }">
                            <label class="block text-xs font-semibold text-gray-700 mb-1.5">4. Upload Payment Proof (Screenshot / Receipt) *</label>
                            <div x-show="proofPreview" class="mb-3 rounded-xl border border-gray-200 bg-[#F8F9FA] p-2">
                                <img :src="proofPreview" alt="Payment proof preview" class="max-h-60 mx-auto rounded-lg object-contain">
                            </div>
                            <label class="flex flex-col items-center justify-center gap-2 w-full rounded-xl border-2 border-dashed border-gray-300 hover:border-red-500 bg-[#F8F9FA] hover:bg-red-50/30 px-4 py-5 cursor-pointer transition">
                                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                    </svg>
                                    <span x-text="proofPreview ? 'Change Payment Proof' : 'Upload Payment Proof'"></span>
                                </span>
                                <span class="text-xs text-gray-500 truncate max-w-full" x-text="proofName || 'Accepted formats: JPG, PNG, WEBP up to 20MB'"></span>
                                <input type="file" name="proof_image" accept="image/*" required @change="if($event.target.files[0]) { proofName = $event.target.files[0].name; proofPreview = URL.createObjectURL($event.target.files[0]); }" class="sr-only">
                            </label>
                        </div>

                        <button type="submit" class="w-full py-3.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold text-sm transition cursor-pointer">
                            Submit payment proof &rarr;
                        </button>
                    </form>
                </div>

                {{-- Live Synced Summary Sidebar --}}
                <div class="lg:col-span-4 lg:sticky lg:top-24">
                    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-4">
                        <h2 class="text-base font-bold text-gray-950">Booking summary</h2>

                        <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
                            <img src="{{ $booking->vehicle->image_url }}" alt="{{ $booking->vehicle->name }}" class="w-16 h-12 rounded-lg object-cover bg-gray-100 shrink-0">
                            <div>
                                <div class="font-bold text-gray-950 text-sm">{{ $booking->vehicle->name }}</div>
                                <div class="text-xs text-gray-500">{{ $booking->vehicle->category }} &bull; {{ $booking->vehicle->fuel_type }}</div>
                            </div>
                        </div>

                        <div class="space-y-2 text-xs text-gray-600 pb-4 border-b border-gray-100">
                            <div class="flex justify-between">
                                <span>Booking Code</span>
                                <span class="font-bold text-gray-950">{{ $booking->booking_code }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Pickup</span>
                                <span class="font-semibold text-gray-900">{{ $booking->pickup_datetime->format('M d, Y g:i A') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Return</span>
                                <span class="font-semibold text-gray-900">{{ $booking->return_datetime->format('M d, Y g:i A') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Duration</span>
                                <span class="font-semibold text-gray-900">{{ $booking->total_days }} day(s)</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span>Paying To</span>
                                <span class="font-semibold text-gray-900 text-right">
                                    <span x-text="paymentMethod === 'credit_card' ? 'Credit Card' : (activeMethod ? activeMethod.name : paymentMethod)"></span>
                                    <span class="block text-[11px] font-normal text-gray-500"
                                          x-show="activeMethod && activeMethod.account_number"
                                          x-text="activeMethod ? ((activeMethod.account_name ? activeMethod.account_name + ' • ' : '') + activeMethod.account_number) : ''"></span>
                                </span>
                            </div>
                        </div>

                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between text-gray-600">
                                <span>Base rate ({{ $booking->total_days }}d &times; ₱{{ number_format((float) $booking->daily_rate_snapshot, 0) }})</span>
                                <span class="font-semibold text-gray-900">₱{{ number_format((float) $booking->base_amount, 2) }}</span>
                            </div>
                            @foreach($booking->addons as $addon)
                                <div class="flex justify-between text-xs text-gray-600">
                                    <span>
                                        {{ $addon->name_snapshot }}
                                        @if($addon->is_insurance_snapshot)
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-bold">Protected</span>
                                        @endif
                                    </span>
                                    <span class="font-semibold text-gray-900">₱{{ number_format((float) $addon->subtotal, 2) }}</span>
                                </div>
                            @endforeach
                            <div class="flex justify-between text-gray-600" x-show="processingFee > 0">
                                <span>Credit Card Fee ({{ number_format((float) $settings->credit_card_fee_percentage, 0) }}%)</span>
                                <span class="font-semibold text-gray-900">₱<span x-text="formatMoney(processingFee)"></span></span>
                            </div>
                            <div class="pt-2 border-t border-gray-200 flex justify-between font-black text-gray-950 text-base">
                                <span>Total</span>
                                <span>₱<span x-text="formatMoney(totalAmount)"></span></span>
                            </div>
                            <div class="bg-[#F8F9FA] rounded-xl p-3 border border-gray-200 space-y-1 text-xs mt-2">
                                <div class="flex justify-between font-bold text-red-600">
                                    <span>Due Now ({{ $booking->payment_option === 'full' ? 'Full Payment' : 'Down Payment' }})</span>
                                    <span>₱<span x-text="formatMoney(amountDueNow)"></span></span>
                                </div>
                                <div class="flex justify-between text-gray-600" x-show="remainingBalance > 0">
                                    <span>Remaining Balance (on pickup)</span>
                                    <span class="font-semibold text-gray-900">₱<span x-text="formatMoney(remainingBalance)"></span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@extends('layouts.admin')

@section('header', 'Telegram alerts')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Configuration Form --}}
        <form action="{{ route('admin.telegram-settings.update') }}" method="POST"
              x-data="{ showToken: false }"
              class="lg:col-span-7 bg-white rounded-2xl border border-gray-200 p-6 space-y-6">
            @csrf @method('PUT')

            <div class="flex items-start justify-between gap-4 pb-4 border-b border-gray-100">
                <div>
                    <h2 class="text-sm font-bold text-gray-950">Bot configuration</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Receive instant Telegram alerts whenever customers submit inquiries, create bookings, sign contracts, or upload payment proofs.</p>
                </div>

                <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer shrink-0">
                    <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $settings->is_enabled)) class="rounded border-gray-300 text-red-600 focus:ring-red-600">
                    <span class="{{ $settings->is_enabled ? 'text-emerald-700' : 'text-gray-500' }}">Enabled</span>
                </label>
            </div>

            <div class="space-y-4">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-gray-700">Telegram Bot Token</label>
                        <button type="button" @click="showToken = !showToken" class="text-[11px] font-semibold text-red-600 hover:underline cursor-pointer">
                            <span x-text="showToken ? 'Hide input' : 'Show input'"></span>
                        </button>
                    </div>
                    <input :type="showToken ? 'text' : 'password'"
                           name="bot_token"
                           value=""
                           autocomplete="new-password"
                           placeholder="{{ $hasDbToken ? 'Token saved in database (leave blank to keep current)' : ($hasEnvToken ? 'Using .env TELEGRAM_BOT_TOKEN (enter value to override)' : 'e.g. 123456789:ABCdefGHIjklMNOpqrsTUVwxyz') }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-mono focus:border-red-600 focus:ring-red-600">
                    <div class="flex flex-wrap items-center justify-between gap-2 mt-1.5">
                        <p class="text-[11px] text-gray-500">
                            @if($hasDbToken)
                                A bot token is saved (masked for security). Leave blank to keep it.
                            @else
                                Leave blank to fall back to <code class="bg-gray-100 px-1 rounded">TELEGRAM_BOT_TOKEN</code> in your server environment.
                            @endif
                        </p>
                        @if($hasDbToken)
                            <label class="inline-flex items-center gap-1.5 text-[11px] text-red-600 font-semibold cursor-pointer">
                                <input type="checkbox" name="clear_bot_token" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-600">
                                Clear saved token
                            </label>
                        @endif
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Target Chat ID(s)</label>
                    <input type="text"
                           name="chat_id"
                           value="{{ old('chat_id', $settings->chat_id) }}"
                           placeholder="{{ $hasEnvChatId ? 'Using .env TELEGRAM_CHAT_ID (enter value to override)' : 'e.g. 123456789 or -1001234567890 (separate multiple with commas)' }}"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm font-mono focus:border-red-600 focus:ring-red-600">
                    <p class="text-[11px] text-gray-500 mt-1">
                        Supports your personal Telegram ID or a group/channel Chat ID (starts with <code class="bg-gray-100 px-1 rounded">-100...</code>). Separate multiple IDs with commas.
                    </p>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Alert Events</h3>

                @foreach([
                    ['notify_on_inquiry', 'New Customer Inquiries', 'Triggered when a visitor submits the Contact / Inquiry form.'],
                    ['notify_on_booking', 'New Bookings (Checkout)', 'Triggered when a customer reserves a vehicle on Step 1 Checkout.'],
                    ['notify_on_contract', 'Digital Contract Signed', 'Triggered when a renter accepts and signs the Car Rental Agreement on Step 2.'],
                    ['notify_on_payment', 'Payment Proof Submitted', 'Triggered when a customer uploads their GCash/Bank/Payment proof on Step 3.'],
                    ['notify_on_status_change', 'Admin Status Updates & Extensions', 'Triggered when bookings are verified, rejected, marked rented, completed, extended, cancelled, or inquiry status changes.'],
                ] as [$field, $title, $desc])
                    <label class="flex items-start gap-3 p-3 rounded-xl border border-gray-200 hover:border-gray-300 cursor-pointer transition">
                        <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $settings->{$field})) class="mt-0.5 rounded border-gray-300 text-red-600 focus:ring-red-600">
                        <span>
                            <span class="block text-xs font-bold text-gray-950">{{ $title }}</span>
                            <span class="block text-[11px] text-gray-500 mt-0.5">{{ $desc }}</span>
                        </span>
                    </label>
                @endforeach
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                Save Telegram Settings
            </button>
        </form>

        {{-- Status, Test Trigger & Quick Setup Guide --}}
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-bold text-gray-950">Connection status</h2>
                    @if($settings->isConfigured())
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Active ({{ count($settings->resolvedChatIds()) }} {{ Str::plural('chat', count($settings->resolvedChatIds())) }})
                        </span>
                    @elseif(! $settings->is_enabled)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200">
                            Paused
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                            Not configured yet
                        </span>
                    @endif
                </div>

                <p class="text-xs text-gray-600 leading-relaxed">
                    Save your Bot Token and Chat ID on the left, then click below to verify that Telegram delivers messages cleanly.
                </p>

                <form action="{{ route('admin.telegram-settings.test') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-gray-950 hover:bg-gray-800 text-white text-xs font-semibold transition cursor-pointer">
                        Send Test Notification
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-3">
                <h2 class="text-sm font-bold text-gray-950">How to set up your Telegram Bot</h2>
                <ol class="list-decimal pl-4 space-y-2 text-xs text-gray-600 leading-relaxed">
                    <li>Open Telegram and message <strong class="text-gray-900">@BotFather</strong>, then send <code class="bg-gray-100 px-1.5 py-0.5 rounded">/newbot</code> and follow the prompts to copy your <strong>Bot Token</strong>.</li>
                    <li>Start a chat with your new bot and tap <strong>Start</strong> (or add the bot as an Admin to your Kalix team group chat).</li>
                    <li>Get your Chat ID from <strong class="text-gray-900">@userinfobot</strong> (or send a message to the bot/group and check <code class="bg-gray-100 px-1 py-0.5 rounded break-all">https://api.telegram.org/bot&lt;TOKEN&gt;/getUpdates</code>).</li>
                    <li>Paste the Bot Token and Chat ID here, click <strong>Save Telegram Settings</strong>, then click <strong>Send Test Notification</strong>.</li>
                </ol>
            </div>
        </div>
    </div>
@endsection

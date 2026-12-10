<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TelegramSetting;
use App\Services\TelegramNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TelegramSettingController extends Controller
{
    public function edit(): View
    {
        $settings = TelegramSetting::current();

        return view('admin.telegram-settings', [
            'settings' => $settings,
            'hasDbToken' => trim((string) $settings->bot_token) !== '',
            'hasEnvToken' => trim((string) config('services.telegram.bot_token')) !== '',
            'hasEnvChatId' => trim((string) config('services.telegram.chat_id')) !== '',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bot_token' => ['nullable', 'string', 'max:255'],
            'chat_id' => ['nullable', 'string', 'max:255'],
        ]);

        $settings = TelegramSetting::current();
        $botTokenInput = trim((string) ($validated['bot_token'] ?? ''));
        $chatId = trim((string) ($validated['chat_id'] ?? ''));

        $resolvedDbToken = $settings->bot_token;
        if ($request->boolean('clear_bot_token')) {
            $resolvedDbToken = null;
        } elseif ($botTokenInput !== '') {
            $resolvedDbToken = $botTokenInput;
        }

        $settings->update([
            'is_enabled' => $request->boolean('is_enabled'),
            'bot_token' => $resolvedDbToken,
            'chat_id' => $chatId !== '' ? $chatId : null,
            'notify_on_inquiry' => $request->boolean('notify_on_inquiry'),
            'notify_on_booking' => $request->boolean('notify_on_booking'),
            'notify_on_contract' => $request->boolean('notify_on_contract'),
            'notify_on_payment' => $request->boolean('notify_on_payment'),
            'notify_on_status_change' => $request->boolean('notify_on_status_change'),
        ]);

        return back()->with('success', 'Telegram notification settings saved.');
    }

    public function test(Request $request, TelegramNotifier $telegram): RedirectResponse
    {
        $result = $telegram->sendTestMessage(
            $request->input('bot_token'),
            $request->input('chat_id')
        );

        if (! $result['ok']) {
            return back()->withErrors([
                'telegram' => 'Telegram test failed: ' . $result['error'],
            ]);
        }

        return back()->with('success', "Test notification sent to {$result['sent_count']} Telegram chat(s).");
    }
}

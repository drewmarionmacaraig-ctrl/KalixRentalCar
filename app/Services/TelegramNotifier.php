<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Inquiry;
use App\Models\TelegramSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TelegramNotifier
{
    private const API_BASE = 'https://api.telegram.org';

    /**
     * Send a Telegram alert for a newly submitted customer inquiry.
     */
    public function notifyInquiry(Inquiry $inquiry): void
    {
        $inquiry->loadMissing('vehicle');

        $lines = [
            '📩 <b>New Customer Inquiry</b>',
            '',
            '<b>Name:</b> ' . e($inquiry->name),
            '<b>Contact:</b> ' . e($inquiry->contact_no),
        ];

        if ($inquiry->email) {
            $lines[] = '<b>Email:</b> ' . e($inquiry->email);
        }

        if ($inquiry->vehicle) {
            $lines[] = '<b>Vehicle:</b> ' . e($inquiry->vehicle->name);
        }

        $lines[] = '<b>Subject:</b> ' . e($inquiry->subject);
        $lines[] = '<b>Message:</b> ' . e(Str::limit($inquiry->message, 600));

        $this->sendEvent(
            'notify_on_inquiry',
            implode("\n", $lines),
            'Open Inquiries',
            route('admin.inquiries.index')
        );
    }

    /**
     * Send a Telegram alert when an admin updates an inquiry status.
     */
    public function notifyInquiryUpdated(Inquiry $inquiry): void
    {
        $inquiry->loadMissing('vehicle');

        $lines = [
            '🗒️ <b>Inquiry Status Updated: ' . e(ucfirst($inquiry->status)) . '</b>',
            '',
            '<b>Name:</b> ' . e($inquiry->name) . ' (' . e($inquiry->contact_no) . ')',
            '<b>Subject:</b> ' . e($inquiry->subject),
        ];

        if ($inquiry->vehicle) {
            $lines[] = '<b>Vehicle:</b> ' . e($inquiry->vehicle->name);
        }

        if ($inquiry->admin_notes) {
            $lines[] = '<b>Notes:</b> ' . e(Str::limit($inquiry->admin_notes, 300));
        }

        $this->sendEvent(
            'notify_on_status_change',
            implode("\n", $lines),
            'Open Inquiries',
            route('admin.inquiries.index')
        );
    }

    /**
     * Send a Telegram alert when a customer creates a new reservation at Step 1 checkout.
     */
    public function notifyBookingCreated(Booking $booking): void
    {
        $lines = array_merge(
            ['🚗 <b>New Booking Created</b>', ''],
            $this->bookingLines($booking),
            [
                '<b>Payment Option:</b> ' . e($this->formatOption($booking->payment_option)) . ' (' . e(strtoupper(str_replace('_', ' ', $booking->payment_method))) . ')',
                '<b>Status:</b> Pending Contract &amp; Payment',
            ]
        );

        $this->sendEvent(
            'notify_on_booking',
            implode("\n", $lines),
            'View Booking',
            route('admin.bookings.show', $booking)
        );
    }

    /**
     * Send a Telegram alert when a renter digitally signs the Rental Agreement.
     */
    public function notifyContractSigned(Booking $booking): void
    {
        $lines = array_merge(
            ['✍️ <b>Rental Agreement Signed</b>', ''],
            $this->bookingLines($booking),
            [
                '<b>Signed By:</b> ' . e($booking->contract_signature_name ?: $booking->renter_name),
                '<b>Signed At:</b> ' . e($booking->contract_accepted_at?->format('M d, Y g:i A') ?? now()->format('M d, Y g:i A')),
            ]
        );

        $this->sendEvent(
            'notify_on_contract',
            implode("\n", $lines),
            'View Booking',
            route('admin.bookings.show', $booking)
        );
    }

    /**
     * Send a Telegram alert when a customer uploads payment proof for verification.
     */
    public function notifyPaymentSubmitted(Booking $booking, BookingPayment $payment): void
    {
        $sentTo = $payment->payment_method_label
            . ($payment->sent_to_details ? ' (' . $payment->sent_to_details . ')' : '');

        $paymentLines = [];
        if ($payment->sent_from_summary) {
            $paymentLines[] = '<b>Sent From:</b> ' . e($payment->sent_from_summary);
        }
        $paymentLines[] = '<b>Sent To:</b> ' . e($sentTo);
        $paymentLines[] = '<b>Amount Submitted:</b> ₱' . number_format((float) $payment->amount, 2);
        $paymentLines[] = '<b>Reference No.:</b> <code>' . e($payment->reference_number) . '</code>';
        $paymentLines[] = '⏳ <i>Ready for Admin verification</i>';

        $lines = array_merge(
            ['💳 <b>Payment Proof Uploaded</b>', ''],
            $this->bookingLines($booking),
            $paymentLines
        );

        $this->sendEvent(
            'notify_on_payment',
            implode("\n", $lines),
            'Review Payment Proof',
            route('admin.bookings.show', $booking)
        );
    }

    /**
     * Send a Telegram alert when an admin verifies, rejects, releases, completes, cancels, or extends a booking.
     */
    public function notifyBookingStatusUpdated(Booking $booking, string $headline, ?string $detail = null): void
    {
        $icon = match ($booking->status) {
            'confirmed' => '✅',
            'rented' => '🔑',
            'completed' => '🏁',
            'cancelled' => '❌',
            'pending_payment' => '⚠️',
            default => '🔔',
        };

        $lines = array_merge(
            ["{$icon} <b>" . e($headline) . '</b>', ''],
            $this->bookingLines($booking),
            ['<b>Status:</b> ' . e(ucwords(str_replace('_', ' ', $booking->status)))]
        );

        if ($detail) {
            $lines[] = '<b>Details:</b> ' . e(Str::limit($detail, 400));
        }

        $this->sendEvent(
            'notify_on_status_change',
            implode("\n", $lines),
            'View Booking',
            route('admin.bookings.show', $booking)
        );
    }

    /**
     * Send a test alert directly from the Admin Telegram settings page and return API status.
     *
     * @return array{ok: bool, sent_count: int, error: ?string}
     */
    public function sendTestMessage(?string $overrideToken = null, ?string $overrideChatId = null): array
    {
        $settings = TelegramSetting::current();
        $token = trim((string) ($overrideToken !== null && $overrideToken !== '' ? $overrideToken : $settings->resolvedBotToken()));
        $chatIds = $settings->resolvedChatIds($overrideChatId !== null && $overrideChatId !== '' ? $overrideChatId : null);

        if ($token === '') {
            return ['ok' => false, 'sent_count' => 0, 'error' => 'Bot Token is required before sending a test alert.'];
        }

        if ($chatIds === []) {
            return ['ok' => false, 'sent_count' => 0, 'error' => 'At least one Telegram Chat ID is required before sending a test alert.'];
        }

        $message = implode("\n", [
            '✅ <b>Kalix Car Rental Palawan</b>',
            'Telegram notifications are connected and ready for inquiries and bookings.',
            '<i>Sent at ' . e(now()->format('M d, Y g:i A')) . '</i>',
        ]);

        $sent = 0;
        foreach ($chatIds as $chatId) {
            $result = $this->sendMessage($token, $chatId, $message, 'Open Admin Dashboard', route('admin.dashboard'));
            if (! $result['ok']) {
                return ['ok' => false, 'sent_count' => $sent, 'error' => $result['error']];
            }
            $sent++;
        }

        return ['ok' => true, 'sent_count' => $sent, 'error' => null];
    }

    /**
     * Dispatch a notification if enabled for the given flag without interrupting user requests on failure.
     */
    private function sendEvent(string $flag, string $text, ?string $actionLabel = null, ?string $actionUrl = null): void
    {
        try {
            $settings = TelegramSetting::current();

            if (! $settings->is_enabled || ! ($settings->{$flag} ?? false)) {
                return;
            }

            $token = $settings->resolvedBotToken();
            $chatIds = $settings->resolvedChatIds();

            if (! $token || $chatIds === []) {
                return;
            }

            foreach ($chatIds as $chatId) {
                $result = $this->sendMessage($token, $chatId, $text, $actionLabel, $actionUrl);
                if (! $result['ok']) {
                    Log::warning('Telegram notification failed', [
                        'event' => $flag,
                        'chat_id' => $chatId,
                        'error' => $result['error'],
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Telegram notification exception', [
                'event' => $flag,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Post a single message via Telegram Bot API sendMessage endpoint.
     *
     * @return array{ok: bool, error: ?string}
     */
    private function sendMessage(
        string $botToken,
        string $chatId,
        string $text,
        ?string $actionLabel = null,
        ?string $actionUrl = null
    ): array {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];

        // Telegram inline_keyboard rejects localhost URLs, so only attach button on HTTPS URLs.
        if ($actionLabel && $actionUrl && str_starts_with($actionUrl, 'https://')) {
            $payload['reply_markup'] = [
                'inline_keyboard' => [
                    [['text' => $actionLabel, 'url' => $actionUrl]],
                ],
            ];
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->post(self::API_BASE . "/bot{$botToken}/sendMessage", $payload);

            if ($response->successful() && $response->json('ok') !== false) {
                return ['ok' => true, 'error' => null];
            }

            $description = $response->json('description') ?: 'HTTP ' . $response->status();

            return ['ok' => false, 'error' => "Chat {$chatId}: {$description}"];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => "Chat {$chatId}: {$e->getMessage()}"];
        }
    }

    /**
     * Format shared booking summary lines across booking lifecycle notifications.
     *
     * @return list<string>
     */
    private function bookingLines(Booking $booking): array
    {
        $booking->loadMissing(['vehicle', 'addons']);

        $lines = [
            '<b>Booking Code:</b> <code>' . e($booking->booking_code) . '</code>',
            '<b>Vehicle:</b> ' . e($booking->vehicle?->name ?? 'N/A'),
            '<b>Renter:</b> ' . e($booking->renter_name) . ' (' . e($booking->contact_no) . ')',
            '<b>Schedule:</b> ' . e($booking->pickup_datetime->format('M d, Y g:i A')) . ' → ' . e($booking->return_datetime->format('M d, Y g:i A')) . ' (' . (int) $booking->total_days . 'd)',
            '<b>Pickup / Return:</b> ' . e($booking->pickup_location) . ' / ' . e($booking->return_location),
        ];

        if ($booking->addons->isNotEmpty()) {
            $addonNames = $booking->addons->pluck('name_snapshot')->implode(', ');
            $lines[] = '<b>Add-ons:</b> ' . e(Str::limit($addonNames, 200));
        }

        $lines[] = '<b>Total:</b> ₱' . number_format((float) $booking->total_amount, 2)
            . ' | <b>Due Now:</b> ₱' . number_format((float) $booking->amount_due_now, 2);

        return $lines;
    }

    private function formatOption(?string $option): string
    {
        return $option === 'full' ? 'Full Payment' : 'Down Payment';
    }
}

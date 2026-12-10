<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PaymentSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class ContractPdfService
{
    public function download(Booking $booking): Response
    {
        return $this->makePdf($booking)->download("KLX-Contract-{$booking->booking_code}.pdf");
    }

    public function stream(Booking $booking): Response
    {
        return $this->makePdf($booking)->stream("KLX-Contract-{$booking->booking_code}.pdf");
    }

    private function makePdf(Booking $booking): \Barryvdh\DomPDF\PDF
    {
        $booking->loadMissing(['vehicle', 'addons']);

        return Pdf::loadView('pdf.contract', [
            'booking' => $booking,
            'paymentSettings' => PaymentSetting::current(),
        ])->setPaper('letter', 'portrait');
    }
}

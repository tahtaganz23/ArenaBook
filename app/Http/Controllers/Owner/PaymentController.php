<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\VerifyPaymentRequest;
use App\Models\Booking;
use App\Services\PaymentVerificationService;
use Illuminate\Http\RedirectResponse;

class PaymentController extends Controller
{
    public function decide(
        VerifyPaymentRequest $request,
        Booking $booking,
        PaymentVerificationService $verification,
    ): RedirectResponse {
        $data = $request->validated();
        $verification->decide(
            $request->user(),
            $booking,
            $data['decision'],
            $data['note'] ?? null
        );

        $message = $data['decision'] === 'verified'
            ? "Pembayaran {$booking->code} terverifikasi dan booking dikonfirmasi."
            : "Bukti pembayaran {$booking->code} ditolak. Pemain dapat mengunggah bukti pengganti.";

        return redirect()->route('owner.dashboard', ['tab' => 'payments'])
            ->with('success', $message);
    }
}

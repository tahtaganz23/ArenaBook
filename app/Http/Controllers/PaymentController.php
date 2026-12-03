<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentProofRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function store(
        StorePaymentProofRequest $request,
        Booking $booking,
        PaymentService $paymentService,
    ): RedirectResponse {
        $file = $request->file('proof');
        $paymentService->storeProof($request->user(), $booking, $file);

        return redirect()
            ->route('player.workspace')
            ->with('success', "Bukti transfer untuk {$booking->code} berhasil dikirim. Menunggu verifikasi pemilik venue.");
    }

    public function showProof(Request $request, Payment $payment): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        $payment->loadMissing('booking.court.venue');
        $booking = $payment->booking;
        abort_unless($booking, 404);

        $venue = $booking->court?->venue;
        $allowed = $user->id === $booking->user_id
            || $user->isAdmin()
            || ($venue && $user->id === $venue->owner_id);

        abort_unless($allowed, 403);

        abort_unless(
            $payment->proof_path && Storage::disk('private')->exists($payment->proof_path),
            404
        );

        $mime = Storage::disk('private')->mimeType($payment->proof_path) ?: 'application/octet-stream';

        return Storage::disk('private')->response($payment->proof_path, null, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\ArenaNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PaymentVerificationService
{
    public function decide(User $owner, Booking $booking, string $decision, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($owner, $booking, $decision, $note): Payment {
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($owner)->authorize('verifyPayment', $lockedBooking);

            if ($lockedBooking->status !== Booking::STATUS_PAID) {
                throw ValidationException::withMessages([
                    'decision' => 'Pembayaran ini sudah diproses atau tidak menunggu verifikasi.',
                ]);
            }

            $payment = Payment::query()
                ->where('booking_id', $lockedBooking->id)
                ->lockForUpdate()
                ->first();

            if (! $payment || $payment->status !== Payment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'decision' => 'Bukti pembayaran tidak tersedia untuk diverifikasi.',
                ]);
            }

            $verified = $decision === Payment::STATUS_VERIFIED;
            if ($verified && (! $payment->proof_path || ! Storage::disk('private')->exists($payment->proof_path))) {
                throw ValidationException::withMessages([
                    'decision' => 'Bukti pembayaran tidak dapat dibuka. Tolak pembayaran dengan alasan agar pemain dapat mengirim ulang.',
                ]);
            }

            $payment->update([
                'status' => $verified ? Payment::STATUS_VERIFIED : Payment::STATUS_REJECTED,
                'verified_by' => $owner->id,
                'verified_at' => now(),
                'note' => $verified ? null : trim((string) $note),
            ]);

            if ($verified) {
                $lockedBooking->update([
                    'status' => Booking::STATUS_CONFIRMED,
                    'expires_at' => null,
                ]);

                $title = 'Pembayaran Dikonfirmasi';
                $message = "Pembayaran untuk {$lockedBooking->code} telah diverifikasi. Pemesanan Anda terkonfirmasi.";
            } else {
                $lockedBooking->update([
                    'status' => Booking::STATUS_PENDING,
                    'expires_at' => now()->addMinutes(Booking::PAYMENT_WINDOW_MINUTES),
                ]);

                $title = 'Bukti Pembayaran Perlu Diperbaiki';
                $message = "Bukti pembayaran {$lockedBooking->code} ditolak. Alasan: ".trim((string) $note).'. Silakan unggah ulang sebelum batas waktu pembayaran.';
            }

            $lockedBooking->loadMissing('user');
            $lockedBooking->user?->notify(new ArenaNotification(
                $title,
                $message,
                'payment',
                route('player.workspace')
            ));

            return $payment->fresh();
        });
    }
}

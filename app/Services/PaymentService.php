<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\ArenaNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PaymentService
{
    public function storeProof(User $player, Booking $booking, UploadedFile $file): Payment
    {
        $filename = Str::uuid()->toString().'.'.$file->extension();
        $path = $file->storeAs('payments', $filename, 'private');
        if ($path === false) {
            throw new RuntimeException('Bukti pembayaran gagal disimpan.');
        }

        $previousPath = null;

        try {
            $payment = DB::transaction(function () use ($player, $booking, $path, &$previousPath): Payment {
                $lockedBooking = Booking::query()
                    ->whereKey($booking->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                Gate::forUser($player)->authorize('uploadPayment', $lockedBooking);

                $payment = Payment::query()
                    ->where('booking_id', $lockedBooking->id)
                    ->lockForUpdate()
                    ->first();

                $previousPath = $payment?->proof_path;
                $payment ??= new Payment(['booking_id' => $lockedBooking->id]);
                $payment->fill([
                    'proof_path' => $path,
                    'status' => Payment::STATUS_PENDING,
                    'note' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ])->save();

                $lockedBooking->update(['status' => Booking::STATUS_PAID]);
                $lockedBooking->load('court.venue.owner');

                $owner = $lockedBooking->court?->venue?->owner;
                if ($owner) {
                    $owner->notify(new ArenaNotification(
                        'Bukti Transfer Baru',
                        "Pemain mengunggah bukti transfer untuk {$lockedBooking->code}. Silakan verifikasi pembayaran.",
                        'payment',
                        Route::has('owner.dashboard') ? route('owner.dashboard') : null
                    ));
                }

                return $payment;
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($path);
            throw $exception;
        }

        if ($previousPath && $previousPath !== $path) {
            Storage::disk('private')->delete($previousPath);
        }

        return $payment;
    }
}

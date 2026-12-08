<?php

namespace App\Services;

use App\Models\Sparring;
use App\Models\SparringRequest;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\ArenaNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class AdminManagementService
{
    public function setVenueStatus(User $admin, Venue $venue, string $status): Venue
    {
        Gate::forUser($admin)->authorize('review', $venue);

        if (! in_array($status, [Venue::STATUS_APPROVED, Venue::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages(['status' => 'Status venue tidak valid.']);
        }

        $venue->update(['status' => $status]);
        $venue->loadMissing('owner');
        $approved = $status === Venue::STATUS_APPROVED;
        $venue->owner?->notify(new ArenaNotification(
            $approved ? 'Venue Disetujui' : 'Pendaftaran Venue Ditolak',
            $approved
                ? "Venue {$venue->name} telah disetujui dan dapat ditemukan oleh pemain."
                : "Pendaftaran venue {$venue->name} belum dapat disetujui. Periksa kembali kelengkapan data venue.",
            'venue',
            route('owner.dashboard', ['tab' => 'venues'])
        ));

        return $venue->fresh();
    }

    public function setUserActive(User $admin, User $target, bool $isActive): User
    {
        if (! $admin->isAdmin() || $admin->id === $target->id || $target->isAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'Admin tidak dapat mengubah status akunnya sendiri atau akun admin lain.',
            ]);
        }

        $target->forceFill(['is_active' => $isActive])->save();
        $target->notify(new ArenaNotification(
            $isActive ? 'Akun Diaktifkan' : 'Akun Dinonaktifkan',
            $isActive
                ? 'Akun Anda telah diaktifkan kembali oleh admin.'
                : 'Akun Anda dinonaktifkan oleh admin. Hubungi pengelola platform jika memerlukan bantuan.',
            'account',
            route('home')
        ));

        return $target->fresh();
    }

    public function cancelSparring(User $admin, Sparring $sparring, string $reason): Sparring
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya admin yang dapat memoderasi jadwal sparring.');
        }

        return DB::transaction(function () use ($sparring, $reason): Sparring {
            $locked = Sparring::query()
                ->whereKey($sparring->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [Sparring::STATUS_OPEN, Sparring::STATUS_MATCHED], true)) {
                throw ValidationException::withMessages([
                    'sparring' => 'Hanya postingan terbuka atau yang sudah cocok dapat dimoderasi.',
                ]);
            }

            $locked->update(['status' => Sparring::STATUS_CANCELLED]);
            $locked->load(['creator', 'requests.user']);

            $teamName = filled($locked->team_name)
                ? $locked->team_name
                : ($locked->creator?->name ? "Tim {$locked->creator->name}" : 'Tim tanpa nama');
            $message = "Postingan Open Sparring {$teamName} dibatalkan oleh admin. Alasan: ".trim($reason);
            $participants = collect([$locked->creator])
                ->merge($locked->requests->where('status', SparringRequest::STATUS_ACCEPTED)->pluck('user'))
                ->filter()
                ->unique('id');

            foreach ($participants as $participant) {
                $participant->notify(new ArenaNotification(
                    'Open Sparring Dibatalkan oleh Admin',
                    $message,
                    'sparring',
                    route('sparrings.index')
                ));
            }

            return $locked->fresh();
        });
    }
}

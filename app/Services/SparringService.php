<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Sparring;
use App\Models\SparringRequest;
use App\Models\User;
use App\Notifications\ArenaNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SparringService
{
    /**
     * Buat postingan Open Sparring dari pemesanan terkonfirmasi (FR-22, BR-04).
     */
    public function createSparring(User $player, Booking $booking, array $data): Sparring
    {
        $booking->loadMissing(['court.sport', 'sparring']);

        if ($booking->user_id !== $player->id) {
            throw ValidationException::withMessages([
                'booking_id' => 'Pemesanan ini bukan milik Anda.',
            ]);
        }

        if (! $booking->canCreateSparring()) {
            throw ValidationException::withMessages([
                'booking_id' => 'Open Sparring hanya dapat dibuat dari pemesanan terkonfirmasi yang belum lewat dan belum memiliki sparring.',
            ]);
        }

        $sparring = Sparring::create([
            'booking_id' => $booking->id,
            'creator_id' => $player->id,
            'team_name' => trim($data['team_name']),
            'sport_id' => $booking->court->sport_id,
            'level' => $data['level'],
            'players_needed' => (int) $data['players_needed'],
            'cost_share' => isset($data['cost_share']) && $data['cost_share'] !== '' ? (int) $data['cost_share'] : null,
            'note' => isset($data['note']) ? trim((string) $data['note']) : null,
            'status' => Sparring::STATUS_OPEN,
        ]);

        $player->notify(new ArenaNotification(
            'Open Sparring Dipublikasikan',
            "Tim {$sparring->team_name} sudah terbuka mencari lawan.",
            'sparring',
            route('player.workspace', ['tab' => 'sparrings'])
        ));

        return $sparring;
    }

    /**
     * Terima atau tolak permintaan lawan (FR-25).
     */
    public function respondToRequest(User $creator, SparringRequest $request, string $decision): SparringRequest
    {
        return DB::transaction(function () use ($creator, $request, $decision): SparringRequest {
            /** @var SparringRequest $locked */
            $locked = SparringRequest::query()
                ->whereKey($request->id)
                ->lockForUpdate()
                ->firstOrFail();

            $sparring = Sparring::query()
                ->whereKey($locked->sparring_id)
                ->lockForUpdate()
                ->firstOrFail();

            $sparring->loadMissing('creator');

            if (! $sparring->isCreator($creator) || ! $sparring->isOpen() || ! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'decision' => 'Permintaan ini tidak dapat diproses.',
                ]);
            }

            if ($decision === SparringRequest::STATUS_ACCEPTED) {
                $locked->update(['status' => SparringRequest::STATUS_ACCEPTED]);

                SparringRequest::query()
                    ->where('sparring_id', $sparring->id)
                    ->where('id', '!=', $locked->id)
                    ->where('status', SparringRequest::STATUS_PENDING)
                    ->get()
                    ->each(function (SparringRequest $other) use ($sparring): void {
                        $other->update(['status' => SparringRequest::STATUS_REJECTED]);
                        $other->loadMissing('user');
                        if ($other->user) {
                            $other->user->notify(new ArenaNotification(
                                'Permintaan Sparring Ditolak',
                                "Permintaan Anda untuk bertanding dengan {$sparring->team_name} tidak diterima.",
                                'sparring',
                                route('sparrings.index')
                            ));
                        }
                    });

                $sparring->update(['status' => Sparring::STATUS_MATCHED]);

                $locked->loadMissing('user');
                if ($locked->user) {
                    $locked->user->notify(new ArenaNotification(
                        'Permintaan Sparring Diterima',
                        "{$sparring->team_name} menerima tantangan Anda. Jadwal sudah dicocokkan.",
                        'sparring',
                        route('player.workspace', ['tab' => 'sparrings'])
                    ));
                }
            } else {
                $locked->update(['status' => SparringRequest::STATUS_REJECTED]);
                $locked->loadMissing('user');
                if ($locked->user) {
                    $locked->user->notify(new ArenaNotification(
                        'Permintaan Sparring Ditolak',
                        "Permintaan Anda untuk bertanding dengan {$sparring->team_name} tidak diterima.",
                        'sparring',
                        route('sparrings.index')
                    ));
                }
            }

            return $locked->fresh();
        });
    }

    /**
     * Tutup sparring dan catat hasil pertandingan (FR-29).
     */
    public function closeSparring(User $creator, Sparring $sparring, string $matchScore, int $sportsmanshipRating): Sparring
    {
        if (! $sparring->isCreator($creator) || $sparring->status !== Sparring::STATUS_MATCHED) {
            throw ValidationException::withMessages([
                'match_score' => 'Hanya sparring yang sudah cocok yang dapat ditutup oleh pembuatnya.',
            ]);
        }

        $sparring->update([
            'match_score' => trim($matchScore),
            'sportsmanship_rating' => $sportsmanshipRating,
            'status' => Sparring::STATUS_CLOSED,
        ]);

        return $sparring->fresh();
    }

    /**
     * Ajukan diri sebagai tim lawan pada Open Sparring (FR-24, BR-05).
     *
     * @throws ValidationException
     */
    public function requestJoin(Sparring $sparring, User $player, string $teamName, string $message): SparringRequest
    {
        if (! $player->isPlayer()) {
            throw ValidationException::withMessages([
                'team_name' => 'Hanya akun Pemain yang dapat mengajukan diri sebagai lawan sparring.',
            ]);
        }

        $sparring->loadMissing('booking', 'creator');

        if (! $sparring->isOpen() || ($sparring->booking && $sparring->booking->isPast())) {
            throw ValidationException::withMessages([
                'sparring' => 'Jadwal sparring ini sudah tidak terbuka.',
            ]);
        }

        if ($sparring->isCreator($player)) {
            throw ValidationException::withMessages([
                'sparring' => 'Anda tidak dapat mengajukan tantangan pada jadwal sparring milik sendiri.',
            ]);
        }

        $alreadyRequested = $sparring->requests()
            ->where('user_id', $player->id)
            ->exists();

        if ($alreadyRequested) {
            throw ValidationException::withMessages([
                'sparring' => 'Anda sudah pernah mengajukan permintaan pada sparring ini.',
            ]);
        }

        $req = SparringRequest::create([
            'sparring_id' => $sparring->id,
            'user_id' => $player->id,
            'team_name' => trim($teamName),
            'message' => trim($message),
            'status' => SparringRequest::STATUS_PENDING,
        ]);

        if ($sparring->creator) {
            $creatorTeam = $sparring->team_name ?: $sparring->creator->name;
            $sparring->creator->notify(new ArenaNotification(
                'Permintaan Lawan Sparring Baru',
                "{$req->team_name} mengajukan diri untuk bertanding melawan {$creatorTeam}.",
                'sparring',
                route('sparrings.index')
            ));
        }

        return $req;
    }
}

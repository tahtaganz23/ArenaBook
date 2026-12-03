<?php

namespace App\Services;

use App\Models\Sparring;
use App\Models\SparringRequest;
use App\Models\User;
use App\Notifications\ArenaNotification;
use Illuminate\Validation\ValidationException;

class SparringService
{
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

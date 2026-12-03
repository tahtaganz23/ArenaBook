<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\Sport;
use App\Models\UserSportLevel;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->update([
            'name' => trim($data['name']),
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
        ]);

        if ($user->isPlayer()) {
            $favoriteSportId = isset($data['favorite_sport_id']) ? (int) $data['favorite_sport_id'] : null;
            $skillLevels = $data['skill_levels'] ?? [];
            $sportIds = Sport::pluck('id')->all();

            foreach ($sportIds as $sportId) {
                $level = $skillLevels[$sportId] ?? UserSportLevel::LEVEL_BEGINNER;
                UserSportLevel::updateOrCreate(
                    ['user_id' => $user->id, 'sport_id' => $sportId],
                    [
                        'level' => $level,
                        'is_favorite' => $favoriteSportId === (int) $sportId,
                    ]
                );
            }
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}

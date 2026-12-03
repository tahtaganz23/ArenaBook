<?php

namespace App\Providers;

use App\Models\Sport;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer(['layouts.app', 'components.account-drawer'], function ($view): void {
            $user = Auth::user();
            $sports = Schema::hasTable('sports') ? Sport::orderBy('id')->get() : collect();

            if ($user) {
                $notifications = $user->notifications()->latest()->limit(15)->get();
                $unreadCount = $user->unreadNotifications()->count();
                $userSportLevels = $user->sportLevels()->get()->keyBy('sport_id');
            } else {
                $notifications = collect();
                $unreadCount = 0;
                $userSportLevels = collect();
            }

            $view->with([
                'navSports' => $sports,
                'navNotifications' => $notifications,
                'navUnreadCount' => $unreadCount,
                'navUserSportLevels' => $userSportLevels,
            ]);
        });
    }
}

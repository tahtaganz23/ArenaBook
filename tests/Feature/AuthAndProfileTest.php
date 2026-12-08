<?php

namespace Tests\Feature;

use App\Models\Sport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_and_home_pages_render_successfully(): void
    {
        $this->get(route('home'))->assertStatus(200)->assertSee('ArenaBook');
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('auth/Login'));
        $this->get(route('register'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('auth/Register'));
        $this->get(route('password.request'))->assertStatus(200)->assertSee('Reset Kata Sandi');
    }

    public function test_user_can_register_as_player_or_owner_but_not_admin(): void
    {
        $response = $this->post(route('register.submit'), [
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'phone' => '081234567890',
            'role' => 'player',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('player.workspace'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'andi@example.com',
            'role' => 'player',
            'is_active' => true,
        ]);

        $this->post(route('logout'));

        // Pastikan eskalasi role 'admin' saat registrasi ditolak
        $escalation = $this->post(route('register.submit'), [
            'name' => 'Fake Admin',
            'email' => 'fakeadmin@example.com',
            'role' => 'admin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $escalation->assertSessionHasErrors('role');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'nonaktif@example.com',
            'password' => 'password123',
            'is_active' => false,
        ]);

        $response = $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_player_can_update_profile_and_sport_levels(): void
    {
        $futsal = Sport::create(['name' => 'Futsal', 'slug' => 'futsal']);
        $badminton = Sport::create(['name' => 'Badminton', 'slug' => 'badminton']);

        /** @var User $player */
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $player->forceFill(['role' => User::ROLE_PLAYER, 'is_active' => true])->save();

        $this->actingAs($player)
            ->put(route('profile.update'), [
                'name' => 'Budi Santoso Updated',
                'phone' => '081999888777',
                'favorite_sport_id' => $futsal->id,
                'skill_levels' => [
                    $futsal->id => 'mahir',
                    $badminton->id => 'menengah',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $player->id,
            'name' => 'Budi Santoso Updated',
            'phone' => '081999888777',
        ]);

        $this->assertDatabaseHas('user_sport_levels', [
            'user_id' => $player->id,
            'sport_id' => $futsal->id,
            'level' => 'mahir',
            'is_favorite' => true,
        ]);

        $this->assertDatabaseHas('user_sport_levels', [
            'user_id' => $player->id,
            'sport_id' => $badminton->id,
            'level' => 'menengah',
            'is_favorite' => false,
        ]);
    }

    public function test_user_can_mark_notifications_as_read(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->forceFill(['role' => User::ROLE_PLAYER, 'is_active' => true])->save();

        $id = (string) Str::uuid();
        DatabaseNotification::create([
            'id' => $id,
            'type' => 'App\\Notifications\\TestNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => ['title' => 'Info', 'message' => 'Tes notifikasi'],
        ]);

        $this->actingAs($user)
            ->post(route('notifications.read', $id))
            ->assertRedirect();

        $this->assertNotNull($user->fresh()->notifications()->find($id)->read_at);
    }
}

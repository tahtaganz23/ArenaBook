<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Sparring;
use App\Models\SparringRequest;
use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\ArenaNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlayerWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function createArena(): array
    {
        $sport = Sport::create(['name' => 'Futsal', 'slug' => 'futsal']);

        $owner = User::factory()->create();
        $owner->forceFill(['role' => User::ROLE_OWNER, 'is_active' => true])->save();

        $player = User::factory()->create();
        $player->forceFill(['role' => User::ROLE_PLAYER, 'is_active' => true])->save();

        $venue = Venue::create([
            'owner_id' => $owner->id,
            'name' => 'Gelora Urban Hub',
            'address' => 'Jl. Sudirman No. 10',
            'city' => 'Pekanbaru',
            'description' => 'Arena futsal berkualitas.',
            'facilities' => ['Parkir Luas'],
            'status' => Venue::STATUS_APPROVED,
        ]);

        $court = Court::create([
            'venue_id' => $venue->id,
            'sport_id' => $sport->id,
            'name' => 'Lapangan Futsal A',
            'floor_type' => 'Interlock',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        return compact('sport', 'owner', 'player', 'venue', 'court');
    }

    private function createBooking(User $player, Court $court, string $status, ?string $date = null): Booking
    {
        return Booking::create([
            'code' => 'ARN-'.strtoupper(fake()->unique()->bothify('????####')),
            'user_id' => $player->id,
            'court_id' => $court->id,
            'date' => $date ?? now()->addDay()->toDateString(),
            'start_time' => '19:00:00',
            'end_time' => '20:00:00',
            'total_price' => 150000,
            'status' => $status,
            'expires_at' => $status === Booking::STATUS_PENDING ? now()->addMinutes(30) : null,
        ]);
    }

    public function test_workspace_only_lists_the_authenticated_players_bookings_and_actions(): void
    {
        $arena = $this->createArena();
        $booking = $this->createBooking($arena['player'], $arena['court'], Booking::STATUS_PENDING);
        $confirmedBooking = $this->createBooking($arena['player'], $arena['court'], Booking::STATUS_CONFIRMED);

        $otherPlayer = User::factory()->create();
        $otherPlayer->forceFill(['role' => User::ROLE_PLAYER, 'is_active' => true])->save();
        $otherBooking = $this->createBooking($otherPlayer, $arena['court'], Booking::STATUS_PENDING);

        $this->actingAs($arena['player'])
            ->get(route('player.workspace'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('player/Workspace')
                ->has('bookings', 2)
                ->where('bookings.1.code', $booking->code));

        $this->actingAs($arena['player'])
            ->get(route('bookings.receipt', $confirmedBooking))
            ->assertOk()
            ->assertSee('Bukti Pemesanan Resmi');

        $this->actingAs($arena['player'])
            ->get(route('player.workspace'))
            ->assertDontSee($otherBooking->code);
    }

    public function test_payment_proof_is_private_and_served_through_the_authorized_endpoint(): void
    {
        Storage::fake('private');

        $arena = $this->createArena();
        $booking = $this->createBooking($arena['player'], $arena['court'], Booking::STATUS_PENDING);

        $otherPlayer = User::factory()->create();
        $otherPlayer->forceFill(['role' => User::ROLE_PLAYER, 'is_active' => true])->save();

        $this->actingAs($otherPlayer)
            ->post(route('bookings.payment.store', $booking), [
                'proof' => UploadedFile::fake()->image('transfer.png'),
            ])
            ->assertForbidden();

        $this->actingAs($arena['player'])
            ->post(route('bookings.payment.store', $booking), [
                'proof' => UploadedFile::fake()->createWithContent('proof.txt', 'not an image'),
            ])
            ->assertSessionHasErrors('proof');

        $this->actingAs($arena['player'])
            ->post(route('bookings.payment.store', $booking), [
                'proof' => UploadedFile::fake()->image('large.png')->size(2049),
            ])
            ->assertSessionHasErrors('proof');

        $this->actingAs($arena['player'])
            ->post(route('bookings.payment.store', $booking), [
                'proof' => UploadedFile::fake()->image('transfer.png'),
            ])
            ->assertRedirect(route('player.workspace'));

        $payment = Payment::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        Storage::disk('private')->assertExists($payment->proof_path);
        $this->assertStringContainsString('/payments/'.$payment->id.'/proof', $payment->proof_url);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $arena['owner']->id,
            'type' => ArenaNotification::class,
        ]);

        $this->actingAs($arena['player'])
            ->get(route('payments.proof', $payment))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($otherPlayer)
            ->get(route('payments.proof', $payment))
            ->assertForbidden();

        $this->actingAs($arena['owner'])
            ->get(route('payments.proof', $payment))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_player_can_cancel_their_own_booking_but_not_another_players_booking(): void
    {
        $arena = $this->createArena();
        $booking = $this->createBooking($arena['player'], $arena['court'], Booking::STATUS_PENDING);

        $otherPlayer = User::factory()->create();
        $otherPlayer->forceFill(['role' => User::ROLE_PLAYER, 'is_active' => true])->save();

        $this->actingAs($otherPlayer)
            ->post(route('bookings.cancel', $booking))
            ->assertForbidden();

        $this->actingAs($arena['player'])
            ->post(route('bookings.cancel', $booking))
            ->assertRedirect(route('player.workspace'));

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
    }

    public function test_player_can_create_and_close_a_sparring_and_review_a_completed_booking(): void
    {
        $arena = $this->createArena();
        $confirmedBooking = $this->createBooking(
            $arena['player'],
            $arena['court'],
            Booking::STATUS_CONFIRMED
        );

        $this->actingAs($arena['player'])
            ->post(route('sparrings.store'), [
                'booking_id' => $confirmedBooking->id,
                'team_name' => 'Garuda Kemang FC',
                'level' => 'menengah',
                'players_needed' => 5,
                'cost_share' => 75000,
                'note' => 'Main sportif.',
            ])
            ->assertRedirect(route('player.workspace', ['tab' => 'sparrings']));

        $sparring = Sparring::where('booking_id', $confirmedBooking->id)->firstOrFail();
        $challenger = User::factory()->create();
        $challenger->forceFill(['role' => User::ROLE_PLAYER, 'is_active' => true])->save();

        $request = SparringRequest::create([
            'sparring_id' => $sparring->id,
            'user_id' => $challenger->id,
            'team_name' => 'Pekanbaru United',
            'message' => 'Siap bertanding.',
            'status' => SparringRequest::STATUS_PENDING,
        ]);

        $this->post(route('sparring-requests.respond', $request), [
            'decision' => SparringRequest::STATUS_ACCEPTED,
        ])->assertRedirect(route('player.workspace', ['tab' => 'sparrings']));

        $this->assertSame(Sparring::STATUS_MATCHED, $sparring->fresh()->status);

        $this->post(route('sparrings.close', $sparring), [
            'match_score' => '5 - 4',
            'sportsmanship_rating' => 5,
        ])->assertRedirect(route('player.workspace', ['tab' => 'sparrings']));

        $this->assertSame(Sparring::STATUS_CLOSED, $sparring->fresh()->status);

        $completedBooking = $this->createBooking(
            $arena['player'],
            $arena['court'],
            Booking::STATUS_COMPLETED,
            now()->subDay()->toDateString()
        );

        $this->post(route('bookings.reviews.store', $completedBooking), [
            'rating' => 5,
            'comment' => 'Lapangan terawat dan nyaman.',
        ])->assertRedirect(route('player.workspace'));

        $this->assertDatabaseHas('reviews', [
            'booking_id' => $completedBooking->id,
            'user_id' => $arena['player']->id,
            'rating' => 5,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $arena['owner']->id,
            'type' => ArenaNotification::class,
        ]);
    }
}

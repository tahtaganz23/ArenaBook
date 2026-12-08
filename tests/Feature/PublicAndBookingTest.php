<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\SlotBlock;
use App\Models\Sparring;
use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicAndBookingTest extends TestCase
{
    use RefreshDatabase;

    private function seedBasicVenue(): array
    {
        $futsal = Sport::create(['name' => 'Futsal', 'slug' => 'futsal']);
        $badminton = Sport::create(['name' => 'Badminton', 'slug' => 'badminton']);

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
            'facilities' => ['Parkir Luas', 'Mushola'],
            'status' => Venue::STATUS_APPROVED,
        ]);

        for ($d = 0; $d <= 6; $d++) {
            OperatingHour::create([
                'venue_id' => $venue->id,
                'day_of_week' => $d,
                'open_time' => '08:00:00',
                'close_time' => '23:00:00',
                'is_closed' => false,
            ]);
        }

        $court = Court::create([
            'venue_id' => $venue->id,
            'sport_id' => $futsal->id,
            'name' => 'Lapangan Futsal A',
            'floor_type' => 'Interlock',
            'price_per_hour' => 150000,
            'peak_price' => 200000,
            'peak_start_time' => '18:00:00',
            'peak_end_time' => '22:00:00',
            'is_active' => true,
        ]);

        return compact('futsal', 'badminton', 'owner', 'player', 'venue', 'court');
    }

    public function test_public_pages_render_and_filter_venues(): void
    {
        $data = $this->seedBasicVenue();

        $pendingVenue = Venue::create([
            'owner_id' => $data['owner']->id,
            'name' => 'Venue Belum Disetujui',
            'address' => 'Jl. Rahasia',
            'city' => 'Dumai',
            'status' => Venue::STATUS_PENDING,
        ]);

        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Gelora Urban Hub')
            ->assertDontSee('Venue Belum Disetujui');

        $this->get(route('venues.index', ['sport' => 'futsal', 'city' => 'Pekanbaru']))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('venues/Index')
                ->has('venues')
                ->where('venues.0.name', 'Gelora Urban Hub'));

        $this->get(route('venues.index', ['sport' => 'badminton']))
            ->assertStatus(200)
            ->assertDontSee('Gelora Urban Hub');

        $this->get(route('venues.show', $data['venue']))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('venues/Show')
                ->where('venue.name', 'Gelora Urban Hub')
                ->where('courts.0.name', 'Lapangan Futsal A'));

        $this->get(route('venues.show', $pendingVenue))
            ->assertStatus(404);
    }

    public function test_venue_slots_json_endpoint_and_peak_hour_booking_prevents_double_booking(): void
    {
        $data = $this->seedBasicVenue();
        $tomorrow = now()->addDay()->toDateString();

        SlotBlock::create([
            'court_id' => $data['court']->id,
            'date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'reason' => 'Perawatan',
        ]);

        $this->getJson(route('venues.slots', [
            'venue' => $data['venue'],
            'court_id' => $data['court']->id,
            'date' => $tomorrow,
        ]))
            ->assertOk()
            ->assertJsonFragment(['hour' => 10, 'state' => 'blocked'])
            ->assertJsonFragment(['hour' => 17, 'price' => 150000, 'is_peak' => false])
            ->assertJsonFragment(['hour' => 18, 'price' => 200000, 'is_peak' => true]);

        // Pesan jam 17 (reguler 150k) + jam 18 (peak 200k) = 350k
        $this->actingAs($data['player'])
            ->post(route('bookings.store'), [
                'court_id' => $data['court']->id,
                'date' => $tomorrow,
                'hours' => [17, 18],
            ])
            ->assertRedirect()
            ->assertSessionHas('booking_created_code');

        $this->assertDatabaseHas('bookings', [
            'user_id' => $data['player']->id,
            'court_id' => $data['court']->id,
            'total_price' => 350000,
            'status' => Booking::STATUS_PENDING,
        ]);

        // BR-01: Pemesan lain mencoba memesan jam 18 yang sudah dikunci -> harus ditolak
        $otherPlayer = User::factory()->create();
        $otherPlayer->forceFill(['role' => User::ROLE_PLAYER, 'is_active' => true])->save();

        $this->actingAs($otherPlayer)
            ->post(route('bookings.store'), [
                'court_id' => $data['court']->id,
                'date' => $tomorrow,
                'hours' => [18],
            ])
            ->assertSessionHasErrors('hours');

        // Jam tidak berurutan harus ditolak
        $this->actingAs($otherPlayer)
            ->post(route('bookings.store'), [
                'court_id' => $data['court']->id,
                'date' => $tomorrow,
                'hours' => [12, 14],
            ])
            ->assertSessionHasErrors('hours');
    }

    public function test_sparring_listing_and_join_request_enforces_br05(): void
    {
        $data = $this->seedBasicVenue();
        $tomorrow = now()->addDay()->toDateString();

        $booking = Booking::create([
            'code' => 'ARN-TEST0001',
            'user_id' => $data['player']->id,
            'court_id' => $data['court']->id,
            'date' => $tomorrow,
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
            'total_price' => 400000,
            'status' => Booking::STATUS_CONFIRMED,
        ]);

        $sparring = Sparring::create([
            'booking_id' => $booking->id,
            'creator_id' => $data['player']->id,
            'team_name' => 'Garuda Kemang FC',
            'sport_id' => $data['futsal']->id,
            'level' => 'menengah',
            'players_needed' => 5,
            'cost_share' => 150000,
            'note' => 'Main sportif.',
            'status' => Sparring::STATUS_OPEN,
        ]);

        $this->get(route('sparrings.index'))
            ->assertStatus(200)
            ->assertSee('Garuda Kemang FC');

        // BR-05: Pembuat tidak bisa mengajukan ke sparring miliknya sendiri
        $this->actingAs($data['player'])
            ->post(route('sparrings.requests.store', $sparring), [
                'team_name' => 'Tim Sendiri',
                'message' => 'Tes',
            ])
            ->assertSessionHasErrors('sparring');

        // Pemain lain bisa mengajukan sekali
        $challenger = User::factory()->create();
        $challenger->forceFill(['role' => User::ROLE_PLAYER, 'is_active' => true])->save();

        $this->actingAs($challenger)
            ->post(route('sparrings.requests.store', $sparring), [
                'team_name' => 'Kemang Squad',
                'message' => 'Siap tanding jam 19:00!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('sparring_requests', [
            'sparring_id' => $sparring->id,
            'user_id' => $challenger->id,
            'team_name' => 'Kemang Squad',
            'status' => 'pending',
        ]);

        // BR-05: Duplikat ditolak
        $this->actingAs($challenger)
            ->post(route('sparrings.requests.store', $sparring), [
                'team_name' => 'Kemang Squad',
                'message' => 'Kirim ulang',
            ])
            ->assertSessionHasErrors('sparring');
    }
}

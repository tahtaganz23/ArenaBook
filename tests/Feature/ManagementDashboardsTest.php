<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Payment;
use App\Models\SlotBlock;
use App\Models\Sparring;
use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\ArenaNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ManagementDashboardsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'is_active' => true,
        ])->save();

        return $user;
    }

    private function venueWithCourt(User $owner, string $status = Venue::STATUS_APPROVED): array
    {
        $sport = Sport::create(['name' => 'Futsal', 'slug' => 'futsal']);
        $venue = Venue::create([
            'owner_id' => $owner->id,
            'name' => 'Arena Utama',
            'address' => 'Jl. Olahraga No. 1',
            'city' => 'Pekanbaru',
            'description' => 'Venue untuk pengujian.',
            'facilities' => ['Parkir'],
            'status' => $status,
        ]);

        foreach (OperatingHour::DAY_NAMES as $day => $name) {
            OperatingHour::create([
                'venue_id' => $venue->id,
                'day_of_week' => $day,
                'open_time' => '08:00:00',
                'close_time' => '24:00:00',
                'is_closed' => false,
            ]);
        }

        $court = Court::create([
            'venue_id' => $venue->id,
            'sport_id' => $sport->id,
            'name' => 'Lapangan A',
            'floor_type' => 'Vinyl',
            'price_per_hour' => 150000,
            'is_active' => true,
        ]);

        return compact('sport', 'venue', 'court');
    }

    public function test_owner_dashboard_is_role_protected_and_renders_all_tabs(): void
    {
        $owner = $this->user(User::ROLE_OWNER);
        $this->venueWithCourt($owner);

        $this->actingAs($owner)
            ->get(route('owner.dashboard', ['tab' => 'overview']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('owner/Dashboard')
                ->where('tab', 'overview')
                ->has('metrics')
                ->has('dailyRevenue', 30)
                ->has('courtPerformance', 1));

        $this->get(route('owner.dashboard', ['tab' => 'schedule']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('owner/Dashboard')
                ->where('tab', 'schedule')
                ->where('venues.0.operating_hours.0.open_time', '08:00'));

        $this->get(route('owner.dashboard', ['tab' => 'venues']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('owner/Dashboard')
                ->where('tab', 'venues')
                ->where('venues.0.courts.0.name', 'Lapangan A')
                ->missing('venues.0.owner_id'));

        $this->actingAs($this->user(User::ROLE_PLAYER))
            ->get(route('owner.dashboard'))
            ->assertForbidden();
    }

    public function test_owner_can_register_private_photo_and_cannot_manage_another_owners_venue(): void
    {
        Storage::fake('private');
        $owner = $this->user(User::ROLE_OWNER);
        $otherOwner = $this->user(User::ROLE_OWNER);

        $this->actingAs($owner)
            ->post(route('owner.venues.store'), [
                'name' => 'Venue Baru',
                'address' => 'Jl. Baru No. 2',
                'city' => 'Dumai',
                'description' => 'Lapangan baru.',
                'facilities' => 'Parkir, Mushola',
                'photo' => UploadedFile::fake()->image('venue.png'),
            ])
            ->assertRedirect(route('owner.dashboard', ['tab' => 'venues']));

        $venue = Venue::query()->where('name', 'Venue Baru')->firstOrFail();
        $this->assertSame(Venue::STATUS_PENDING, $venue->status);
        $this->assertSame($owner->id, $venue->owner_id);
        Storage::disk('private')->assertExists($venue->photo);

        $this->get(route('venues.photo', $venue))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($otherOwner)
            ->get(route('venues.photo', $venue))
            ->assertNotFound();

        auth()->logout();
        $this->get(route('venues.photo', $venue))->assertNotFound();

        $this->actingAs($owner)
            ->put(route('owner.venues.update', $venue), [
                'name' => 'Venue Baru Diperbarui',
                'address' => 'Jl. Baru No. 2',
                'city' => 'Dumai',
                'status' => Venue::STATUS_APPROVED,
            ])
            ->assertRedirect(route('owner.dashboard', ['tab' => 'venues']));

        $this->assertDatabaseHas('venues', [
            'id' => $venue->id,
            'status' => Venue::STATUS_PENDING,
            'name' => 'Venue Baru Diperbarui',
        ]);

        $foreignVenue = $this->venueWithCourt($otherOwner)['venue'];
        $this->put(route('owner.venues.update', $foreignVenue), [
            'name' => 'Tidak boleh',
            'address' => $foreignVenue->address,
            'city' => $foreignVenue->city,
        ])->assertForbidden();
    }

    public function test_owner_can_update_hours_and_create_blocks_with_24_hour_end_boundary(): void
    {
        $owner = $this->user(User::ROLE_OWNER);
        $setup = $this->venueWithCourt($owner);
        $tomorrow = now()->addDay()->toDateString();

        $hours = [];
        foreach (OperatingHour::DAY_NAMES as $day => $name) {
            $hours[] = [
                'day_of_week' => $day,
                'open_time' => '08:00',
                'close_time' => '24:00',
                'is_closed' => '0',
            ];
        }

        $this->actingAs($owner)
            ->put(route('owner.operating-hours.update', $setup['venue']), ['hours' => $hours])
            ->assertRedirect(route('owner.dashboard', ['tab' => 'schedule', 'venue_id' => $setup['venue']->id]));

        $this->assertDatabaseHas('operating_hours', [
            'venue_id' => $setup['venue']->id,
            'day_of_week' => now()->addDay()->dayOfWeek,
            'close_time' => '24:00:00',
        ]);

        $this->post(route('owner.slot-blocks.store'), [
            'court_id' => $setup['court']->id,
            'date' => $tomorrow,
            'start_time' => '22:00',
            'end_time' => '24:00',
            'reason' => 'Perawatan malam',
        ])->assertSessionHasNoErrors();

        $block = SlotBlock::query()
            ->where('court_id', $setup['court']->id)
            ->whereDate('date', $tomorrow)
            ->firstOrFail();
        $this->assertSame('22:00:00', $block->start_time);
        $this->assertSame('24:00:00', $block->end_time);

        $booking = Booking::create([
            'code' => 'ARN-CONFLICT1',
            'user_id' => $this->user(User::ROLE_PLAYER)->id,
            'court_id' => $setup['court']->id,
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '22:00:00',
            'end_time' => '23:00:00',
            'total_price' => 150000,
            'status' => Booking::STATUS_CONFIRMED,
        ]);
        BookingSlot::create([
            'booking_id' => $booking->id,
            'court_id' => $setup['court']->id,
            'date' => $booking->date,
            'start_time' => '22:00:00',
        ]);

        $this->post(route('owner.slot-blocks.store'), [
            'court_id' => $setup['court']->id,
            'date' => $booking->date->toDateString(),
            'start_time' => '22:00',
            'end_time' => '24:00',
            'reason' => 'Perawatan malam',
        ])->assertSessionHasErrors('start_time');
    }

    public function test_owner_can_verify_or_reject_only_payments_for_owned_bookings(): void
    {
        Notification::fake();
        Storage::fake('private');
        $owner = $this->user(User::ROLE_OWNER);
        $setup = $this->venueWithCourt($owner);
        $player = $this->user(User::ROLE_PLAYER);
        $booking = Booking::create([
            'code' => 'ARN-VERIFY01',
            'user_id' => $player->id,
            'court_id' => $setup['court']->id,
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '19:00:00',
            'total_price' => 150000,
            'status' => Booking::STATUS_PAID,
        ]);
        Payment::create([
            'booking_id' => $booking->id,
            'proof_path' => 'payments/proof.png',
            'status' => Payment::STATUS_PENDING,
        ]);
        Storage::disk('private')->put('payments/proof.png', 'proof-image');

        $this->actingAs($owner)
            ->post(route('owner.payments.decide', $booking), ['decision' => 'verified'])
            ->assertRedirect(route('owner.dashboard', ['tab' => 'payments']));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_CONFIRMED,
        ]);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'status' => Payment::STATUS_VERIFIED,
            'verified_by' => $owner->id,
        ]);
        Notification::assertSentTo($player, ArenaNotification::class);

        $rejectedBooking = Booking::create([
            'code' => 'ARN-REJECT01',
            'user_id' => $player->id,
            'court_id' => $setup['court']->id,
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '19:00:00',
            'end_time' => '20:00:00',
            'total_price' => 150000,
            'status' => Booking::STATUS_PAID,
        ]);
        Payment::create([
            'booking_id' => $rejectedBooking->id,
            'proof_path' => 'payments/rejected-proof.png',
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->get(route('owner.dashboard', ['tab' => 'payments']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('owner/Dashboard')
                ->where('payments.0.proof_url', null)
                ->missing('payments.0.proof_path'));

        $this->post(route('owner.payments.decide', $rejectedBooking), ['decision' => 'verified'])
            ->assertSessionHasErrors('decision');

        $this->assertDatabaseHas('bookings', [
            'id' => $rejectedBooking->id,
            'status' => Booking::STATUS_PAID,
        ]);

        $this->actingAs($owner)
            ->post(route('owner.payments.decide', $rejectedBooking), [
                'decision' => 'rejected',
                'note' => 'Nominal transfer tidak sesuai.',
            ])
            ->assertRedirect(route('owner.dashboard', ['tab' => 'payments']));

        $this->assertDatabaseHas('bookings', [
            'id' => $rejectedBooking->id,
            'status' => Booking::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $rejectedBooking->id,
            'status' => Payment::STATUS_REJECTED,
            'note' => 'Nominal transfer tidak sesuai.',
        ]);
        $this->assertNotNull($rejectedBooking->fresh()->expires_at);
        $this->assertFalse(Storage::disk('private')->exists('payments/rejected-proof.png'));

        $foreignOwner = $this->user(User::ROLE_OWNER);
        $this->actingAs($foreignOwner)
            ->post(route('owner.payments.decide', $booking), ['decision' => 'verified'])
            ->assertForbidden();
    }

    public function test_admin_can_approve_venues_manage_accounts_and_moderate_sparrings(): void
    {
        Notification::fake();
        $admin = $this->user(User::ROLE_ADMIN);
        $owner = $this->user(User::ROLE_OWNER);
        $player = $this->user(User::ROLE_PLAYER);
        $setup = $this->venueWithCourt($owner, Venue::STATUS_PENDING);
        $booking = Booking::create([
            'code' => 'ARN-SPARRING1',
            'user_id' => $player->id,
            'court_id' => $setup['court']->id,
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '19:00:00',
            'total_price' => 150000,
            'status' => Booking::STATUS_CONFIRMED,
        ]);
        $sparring = Sparring::create([
            'booking_id' => $booking->id,
            'creator_id' => $player->id,
            'team_name' => null,
            'sport_id' => $setup['sport']->id,
            'level' => 'menengah',
            'players_needed' => 5,
            'cost_share' => 30000,
            'status' => Sparring::STATUS_OPEN,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Dashboard')
                ->where('tab', 'stats')
                ->where('stats.pending_venues', 1)
                ->has('pendingVenues', 1));
        $this->get(route('admin.dashboard', ['tab' => 'venues']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Dashboard')
                ->where('tab', 'venues')
                ->has('venues', 1)
                ->where('venues.0.name', 'Arena Utama')
                ->where('venuesPagination.total', 1));
        $this->get(route('admin.dashboard', ['tab' => 'users']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Dashboard')
                ->where('tab', 'users')
                ->has('users', 3)
                ->where('usersPagination.total', 3)
                ->missing('users.0.password')
                ->missing('users.0.remember_token'));
        $this->get(route('admin.dashboard', ['tab' => 'users', 'q' => $player->email]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Dashboard')
                ->where('search', $player->email)
                ->has('users', 1)
                ->where('users.0.email', $player->email));
        $this->get(route('admin.dashboard', ['tab' => 'sparrings']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Dashboard')
                ->where('tab', 'sparrings')
                ->has('sparrings', 1)
                ->where('sparrings.0.team_name', "Tim {$player->name}")
                ->where('sparrings.0.can_moderate', true));

        $this->put(route('admin.venues.status', $setup['venue']), ['status' => Venue::STATUS_APPROVED])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'venues']));
        $this->assertDatabaseHas('venues', ['id' => $setup['venue']->id, 'status' => Venue::STATUS_APPROVED]);

        $this->put(route('admin.users.status', $player), ['is_active' => '0'])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'users']));
        $this->assertDatabaseHas('users', ['id' => $player->id, 'is_active' => false]);

        $this->post(route('admin.sparrings.cancel', $sparring), ['reason' => 'Pelanggaran aturan komunitas.'])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'sparrings']));
        $this->assertDatabaseHas('sparrings', ['id' => $sparring->id, 'status' => Sparring::STATUS_CANCELLED]);
        Notification::assertSentTo($owner, ArenaNotification::class);
        Notification::assertSentTo($player, ArenaNotification::class);

        $this->put(route('admin.users.status', $admin), ['is_active' => '0'])->assertForbidden();
        $this->actingAs($player)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_scheduled_lifecycle_expires_and_completes_bookings_and_closes_sparrings(): void
    {
        Notification::fake();
        $this->travelTo(now()->startOfDay()->addHours(12));
        $owner = $this->user(User::ROLE_OWNER);
        $setup = $this->venueWithCourt($owner);
        $player = $this->user(User::ROLE_PLAYER);

        $expired = Booking::create([
            'code' => 'ARN-EXPIRE01',
            'user_id' => $player->id,
            'court_id' => $setup['court']->id,
            'date' => now()->toDateString(),
            'start_time' => '15:00:00',
            'end_time' => '16:00:00',
            'total_price' => 150000,
            'status' => Booking::STATUS_PENDING,
            'expires_at' => now()->subMinute(),
        ]);
        BookingSlot::create([
            'booking_id' => $expired->id,
            'court_id' => $setup['court']->id,
            'date' => $expired->date,
            'start_time' => '15:00:00',
        ]);

        $completed = Booking::create([
            'code' => 'ARN-DONE0001',
            'user_id' => $player->id,
            'court_id' => $setup['court']->id,
            'date' => now()->subDay()->toDateString(),
            'start_time' => '15:00:00',
            'end_time' => '16:00:00',
            'total_price' => 150000,
            'status' => Booking::STATUS_CONFIRMED,
        ]);
        $sparring = Sparring::create([
            'booking_id' => $completed->id,
            'creator_id' => $player->id,
            'team_name' => 'Selesai Otomatis',
            'sport_id' => $setup['sport']->id,
            'level' => 'menengah',
            'players_needed' => 3,
            'cost_share' => 50000,
            'status' => Sparring::STATUS_OPEN,
        ]);

        $this->artisan('arenabook:maintain-bookings')->assertSuccessful();

        $this->assertDatabaseHas('bookings', ['id' => $expired->id, 'status' => Booking::STATUS_EXPIRED]);
        $this->assertDatabaseHas('bookings', ['id' => $completed->id, 'status' => Booking::STATUS_COMPLETED]);
        $this->assertDatabaseHas('sparrings', ['id' => $sparring->id, 'status' => Sparring::STATUS_CLOSED]);
        $this->assertDatabaseMissing('booking_slots', ['booking_id' => $expired->id]);
        Notification::assertSentTo($player, ArenaNotification::class);
    }
}

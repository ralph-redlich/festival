<?php

namespace Tests\Feature;

use App\Models\Attendee;
use App\Models\Event;
use App\Models\Organiser;
use App\Models\User;
use App\Models\Venue;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

abstract class PanelTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Never let a panel test touch a real database.
        $this->assertSame(':memory:', config('database.connections.'.config('database.default').'.database'));

        foreach (['admin', 'organiser', 'attendee'] as $role) {
            Role::findOrCreate($role);
        }

        Mail::fake();
        Notification::fake();
    }

    protected function admin(): User
    {
        $user = User::factory()->create(['email' => config('festival.admin_email')]);
        $user->assignRole('admin');

        return $user;
    }

    protected function organiser(string $status = 'activated'): User
    {
        $user = User::factory()->create();
        $user->assignRole('organiser');

        $organiser = Organiser::create([
            'name' => $user->name,
            'slug' => 'org-'.$user->id,
            'email' => $user->email,
            'org' => "Org {$user->id}",
            'phone' => '0871234567',
            'user_id' => $user->id,
            'status' => $status,
        ]);

        $user->forceFill(['organiser_id' => $organiser->id])->save();

        return $user;
    }

    protected function eventFor(User $user, array $attributes = []): Event
    {
        $venue = Venue::create(['name' => 'Hall', 'town' => 'Tralee', 'eircode' => 'V92', 'county' => 'Kerry', 'user_id' => $user->id]);

        return Event::create([
            'name' => 'Walk '.uniqid(),
            'slug' => 'walk-'.uniqid(),
            'start_date' => config('festival.festival_start_date'),
            'start_time' => '10:00:00',
            'description' => '<p>A walk</p>',
            'type' => 'outdoor',
            'venue_id' => $venue->id,
            'user_id' => $user->id,
            'status' => 'published',
            'theme' => json_encode(['connect']),
            'target' => json_encode(['family']),
            'phone' => '0871234567',
            ...$attributes,
        ]);
    }

    protected function attendee(Event $event, array $attributes = []): Attendee
    {
        return Attendee::create(['name' => 'Pat', 'email' => 'pat@example.com', 'event_id' => $event->id, ...$attributes]);
    }

    protected function usePanel(string $panel): void
    {
        Filament::setCurrentPanel(Filament::getPanel($panel));
    }
}

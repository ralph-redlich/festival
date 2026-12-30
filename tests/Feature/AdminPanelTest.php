<?php

namespace Tests\Feature;

use App\Filament\Admin\Pages\SiteSettings;
use App\Filament\Admin\Resources\AttendeeResource\Pages\ListAttendees;
use App\Filament\Admin\Resources\EventResource\Pages\EditEvent;
use App\Filament\Admin\Resources\EventResource\Pages\ListEvents;
use App\Filament\Admin\Resources\EventResource\Pages\ViewEvent;
use App\Filament\Admin\Resources\OrganiserResource\Pages\CreateOrganiser;
use App\Filament\Admin\Resources\OrganiserResource\Pages\ListOrganisers;
use App\Filament\Admin\Resources\UserResource\Pages\ManageUsers;
use App\Filament\Admin\Resources\VenueResource\Pages\ManageVenues;
use App\Filament\Admin\Widgets\FestivalStats;
use App\Filament\Admin\Widgets\PendingEvents;
use App\Models\Attendee;
use App\Models\Organiser;
use App\Models\Setting;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\AccountActivation;
use App\Notifications\EventDocumentRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class AdminPanelTest extends PanelTestCase
{
    public function test_only_admins_reach_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->actingAs($this->organiser())->get('/admin')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin')->assertOk();
    }

    public function test_every_admin_page_renders(): void
    {
        $organiser = $this->organiser();
        $event = $this->eventFor($organiser, ['status' => 'pending']);
        $this->attendee($event);
        $this->eventFor($organiser, ['type' => 'online', 'venue_id' => null]);
        $this->actingAs($this->admin());

        foreach ([
            '/admin', '/admin/events', "/admin/events/{$event->id}", "/admin/events/{$event->id}/edit",
            '/admin/organisers', '/admin/organisers/create', "/admin/organisers/{$organiser->organiser_id}",
            '/admin/attendees', '/admin/venues', '/admin/users', '/admin/settings',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->usePanel('admin');
        Livewire::test(FestivalStats::class)->assertOk();
        Livewire::test(PendingEvents::class)->assertCanSeeTableRecords([$event]);
    }

    public function test_events_can_be_approved_unpublished_and_edited(): void
    {
        $event = $this->eventFor($this->organiser(), ['status' => 'pending']);
        $this->actingAs($this->admin());
        $this->usePanel('admin');

        Livewire::test(ListEvents::class)->filterTable('year', null)->callTableAction('publish', $event);
        $this->assertSame('published', $event->fresh()->status);

        Livewire::test(ViewEvent::class, ['record' => $event->id])->callAction('unpublish');
        $this->assertSame('pending', $event->fresh()->status);

        Livewire::test(ViewEvent::class, ['record' => $event->id])->callAction('requestDocuments', ['message' => 'Insurance please']);
        Notification::assertSentTo($event->user, EventDocumentRequest::class);

        Livewire::test(EditEvent::class, ['record' => $event->id])
            ->fillForm(['name' => 'Renamed walk'])
            ->call('save')
            ->assertHasNoFormErrors();

        $event->refresh();
        $this->assertSame('Renamed walk', $event->name);
        $this->assertStringEndsWith('renamed-walk', $event->slug);
        $this->assertSame(['connect'], json_decode($event->theme, true));
        $this->assertSame(['family'], json_decode($event->target, true));
        $this->assertSame('pending', $event->status);
    }

    public function test_bulk_status_change_and_delete_protect_events_with_attendees(): void
    {
        $organiser = $this->organiser();
        $booked = $this->eventFor($organiser);
        $this->attendee($booked);
        $empty = $this->eventFor($organiser);
        $this->actingAs($this->admin());
        $this->usePanel('admin');

        Livewire::test(ListEvents::class)->filterTable('year', null)
            ->callTableBulkAction('changeStatus', [$booked, $empty], ['status' => 'draft']);
        $this->assertSame('draft', $booked->fresh()->status);

        Livewire::test(ListEvents::class)->filterTable('year', null)->callTableBulkAction('delete', [$booked, $empty]);
        $this->assertNotSoftDeleted($booked);
        $this->assertSoftDeleted($empty);
    }

    public function test_deleting_a_cancelled_event_removes_registrations_without_emailing_the_waiting_list(): void
    {
        $event = $this->eventFor($this->organiser(), ['status' => 'cancelled', 'limited' => true, 'attendees' => 1]);
        $this->attendee($event);
        $this->attendee($event, ['waiting_status' => true]);
        $this->actingAs($this->admin());
        $this->usePanel('admin');

        Livewire::test(ListEvents::class)->filterTable('year', null)->callTableAction('delete', $event);

        $this->assertSoftDeleted($event);
        $this->assertSame(0, Attendee::withTrashed()->count());
        Mail::assertNothingSent();
    }

    public function test_exports_download(): void
    {
        Excel::fake();
        $event = $this->eventFor($this->organiser());
        $this->attendee($event);
        $this->actingAs($this->admin());
        $this->usePanel('admin');

        Livewire::test(ListEvents::class)->callAction('export');
        Excel::assertDownloaded('events-export.xlsx');
        Livewire::test(ListEvents::class)->callAction('exportAll');
        Excel::assertDownloaded('all-events-export.xlsx');
        Livewire::test(ListOrganisers::class)->callAction('export');
        Excel::assertDownloaded('organisers-list.xlsx');
        Livewire::test(ListAttendees::class)->callAction('export');
        Excel::assertDownloaded('all-attendee-list.xlsx');
    }

    public function test_organisers_can_be_created_disabled_enabled_and_deleted(): void
    {
        $this->actingAs($this->admin());
        $this->usePanel('admin');

        Livewire::test(CreateOrganiser::class)
            ->fillForm([
                'name' => 'Mary', 'email' => 'mary@example.com', 'phone' => '1', 'org' => 'Choir',
                'garda_vetting' => 1, 'public_liability_insurance' => 0, 'indemnity_insurance' => 0,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $pending = Organiser::where('email', 'mary@example.com')->sole();
        Notification::assertSentTo($pending, AccountActivation::class);

        $active = $this->organiser()->organiser()->first();

        Livewire::test(ListOrganisers::class)->callTableAction('disable', $active);
        $this->assertSame('disabled', $active->fresh()->status);
        Livewire::test(ListOrganisers::class)->callTableAction('enable', $active);
        $this->assertSame('activated', $active->fresh()->status);

        Livewire::test(ListOrganisers::class)
            ->assertTableActionHidden('delete', $active)
            ->callTableAction('delete', $pending);
        $this->assertModelMissing($pending);
    }

    public function test_attendees_can_be_deleted_by_year(): void
    {
        $event = $this->eventFor($this->organiser());
        $old = $this->attendee($event);
        $old->forceFill(['created_at' => '2023-05-01'])->save();
        $recent = $this->attendee($event);
        $this->actingAs($this->admin());
        $this->usePanel('admin');

        Livewire::test(ListAttendees::class)->callAction('deleteByYear', ['year' => 2023]);

        $this->assertSoftDeleted($old);
        $this->assertNotSoftDeleted($recent);
    }

    public function test_venues_and_users_can_be_managed(): void
    {
        $event = $this->eventFor($this->organiser());
        $this->actingAs($admin = $this->admin());
        $this->usePanel('admin');

        Livewire::test(ManageVenues::class)
            ->assertTableActionHidden('delete', $event->venue)
            ->callAction('create', ['name' => 'Library', 'town' => 'Dingle', 'eircode' => 'V92X'])
            ->assertHasNoActionErrors();
        $this->assertDatabaseHas('venues', ['name' => 'Library', 'county' => 'Kerry', 'user_id' => $admin->id]);

        Livewire::test(ManageVenues::class)->callTableAction('delete', Venue::where('name', 'Library')->sole());
        $this->assertDatabaseMissing('venues', ['name' => 'Library']);

        $password = $admin->password;
        Livewire::test(ManageUsers::class)
            ->assertTableActionHidden('delete', $admin)
            ->callTableAction('edit', $admin, ['name' => 'Boss'])
            ->assertHasNoTableActionErrors();
        $this->assertSame($password, $admin->fresh()->password);

        Livewire::test(ManageUsers::class)->callAction('create', [
            'name' => 'New', 'email' => 'new@example.com', 'password' => 'secret-password',
            'roles' => [Role::findByName('admin')->id],
        ])->assertHasNoActionErrors();
        $this->assertTrue(Hash::check('secret-password', User::where('email', 'new@example.com')->sole()->password));
    }

    public function test_settings_are_saved(): void
    {
        Setting::create(['setting_name' => 'booking_start_date', 'setting_value' => json_encode('2020-01-01')]);
        $this->actingAs($this->admin());
        $this->usePanel('admin');

        // An old, unchanged booking date must not block saving the banner.
        Livewire::test(SiteSettings::class)
            ->fillForm(['banner_text' => 'Welcome', 'banner_visibility' => true])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(['text' => 'Welcome', 'visibility' => true], json_decode(Cache::get('homepage_banner'), true));

        Livewire::test(SiteSettings::class)
            ->fillForm(['booking_start_date' => '2021-01-01'])
            ->call('save')
            ->assertHasFormErrors(['booking_start_date']);

        $future = now()->addMonth()->toDateString();
        Livewire::test(SiteSettings::class)->fillForm(['booking_start_date' => $future])->call('save')->assertHasNoFormErrors();
        $this->assertSame($future, json_decode(Setting::where('setting_name', 'booking_start_date')->value('setting_value')));
    }

    public function test_the_old_public_ways_to_become_admin_are_gone(): void
    {
        $this->post('/register-admin', ['name' => 'x', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertNotFound();
        $this->get('/register')->assertRedirect('/join-us');
        $this->assertDatabaseCount('users', 0);
    }
}

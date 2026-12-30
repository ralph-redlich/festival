<?php

namespace Tests\Feature;

use App\Filament\Organiser\Pages\OrganisationProfile;
use App\Filament\Organiser\Resources\AttendeeResource\Pages\ListAttendees;
use App\Filament\Organiser\Resources\DocumentResource\Pages\ManageDocuments;
use App\Filament\Organiser\Resources\EventResource\Pages\CreateEvent;
use App\Filament\Organiser\Resources\EventResource\Pages\EditEvent;
use App\Filament\Organiser\Resources\EventResource\Pages\ListEvents;
use App\Jobs\EventCancelledNotification;
use App\Jobs\MessageEmailToAttendees;
use App\Models\Document;
use App\Models\Event;
use App\Notifications\EventSubmitted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

class OrganiserPanelTest extends PanelTestCase
{
    public function test_every_organiser_page_renders(): void
    {
        $user = $this->organiser();
        $event = $this->eventFor($user);
        $this->attendee($event);
        $this->actingAs($user);

        $this->get('/dashboard')->assertRedirect('/dashboard/events');

        foreach (['events', 'events/create', "events/{$event->id}/edit", 'attendees', 'documents', 'profile'] as $page) {
            $this->get("/dashboard/{$page}")->assertOk();
        }
    }

    public function test_access_is_limited_to_active_organisers_and_their_own_records(): void
    {
        $other = $this->eventFor($this->organiser());
        $theirs = $this->attendee($other);
        $user = $this->organiser();

        $this->actingAs($this->admin())->get('/dashboard/events')->assertForbidden();

        $this->actingAs($user);
        $this->get("/dashboard/events/{$other->id}/edit")->assertNotFound();
        $this->get("/event-preview/{$other->slug}")->assertForbidden();

        $this->usePanel('organiser');
        Livewire::test(ListEvents::class)->assertCanNotSeeTableRecords([$other]);
        Livewire::test(ListAttendees::class)->assertCanNotSeeTableRecords([$theirs]);

        $this->actingAs($this->organiser('disabled'))->get('/dashboard/events')->assertRedirect('/#messages');
        $this->assertGuest();
    }

    private function newEventData(): array
    {
        return [
            'name' => 'Sea swim',
            'start_date' => config('festival.festival_start_date'),
            'start_time' => '09:00',
            'end_time' => '10:00',
            'type' => 'online',
            'description' => '<p>Bring a <strong>towel</strong></p>',
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
            'theme' => ['connect', 'give'],
            'target' => ['family'],
            'phone' => '0871234567',
        ];
    }

    public function test_events_can_be_submitted_or_saved_as_draft(): void
    {
        Storage::fake('covers');
        Queue::fake();
        $admin = $this->admin();
        $this->actingAs($user = $this->organiser());
        $this->usePanel('organiser');

        Livewire::test(CreateEvent::class)->fillForm($this->newEventData())->call('create')->assertHasNoFormErrors();

        $event = Event::sole();
        $this->assertSame('pending', $event->status);
        $this->assertSame($user->id, (int) $event->user_id);
        $this->assertNull($event->venue_id);
        $this->assertStringContainsString('<strong>towel</strong>', $event->description);
        $this->assertSame(['connect', 'give'], json_decode($event->theme, true));
        $this->assertNotNull($event->getFirstMedia('cover'));
        Notification::assertSentToTimes($admin, EventSubmitted::class, 1);

        Livewire::test(CreateEvent::class)->fillForm($this->newEventData())->call('saveDraft')->assertHasNoFormErrors();
        $this->assertSame('draft', Event::latest('id')->first()->status);
        Notification::assertSentToTimes($admin, EventSubmitted::class, 1);
    }

    public function test_event_validation(): void
    {
        $this->actingAs($this->organiser());
        $this->usePanel('organiser');

        Livewire::test(CreateEvent::class)
            ->fillForm([
                'name' => 'x', 'type' => 'indoor', 'venue_id' => null,
                'start_date' => '2030-01-01', 'start_time' => '10:00', 'end_time' => '09:00',
            ])
            ->call('create')
            ->assertHasFormErrors(['venue_id', 'start_date', 'end_time', 'description', 'cover', 'theme', 'phone']);
    }

    public function test_a_draft_can_be_edited_and_submitted(): void
    {
        $admin = $this->admin();
        $user = $this->organiser();
        $event = $this->eventFor($user, ['status' => 'draft']);
        $this->actingAs($user);
        $this->usePanel('organiser');

        Livewire::test(EditEvent::class, ['record' => $event->id])->call('save')->assertHasNoFormErrors();
        $this->assertSame('draft', $event->fresh()->status);
        $this->assertSame($event->venue_id, $event->fresh()->venue_id);
        Notification::assertNothingSent();

        Livewire::test(EditEvent::class, ['record' => $event->id])->call('submit')->assertHasNoFormErrors();
        $this->assertSame('pending', $event->fresh()->status);
        Notification::assertSentTo($admin, EventSubmitted::class);
    }

    public function test_cancel_message_and_delete(): void
    {
        Queue::fake();
        $user = $this->organiser();
        $booked = $this->eventFor($user);
        $this->attendee($booked);
        $empty = $this->eventFor($user);
        $this->actingAs($user);
        $this->usePanel('organiser');

        Livewire::test(ListEvents::class)
            ->assertTableActionHidden('delete', $booked)
            ->assertTableActionHidden('message', $empty)
            ->callTableAction('message', $booked, ['subject' => 'Hi', 'message' => 'See you']);
        Queue::assertPushed(MessageEmailToAttendees::class, 1);

        Livewire::test(ListEvents::class)->callTableAction('cancel', $booked);
        $this->assertSame('cancelled', $booked->fresh()->status);
        Queue::assertPushed(EventCancelledNotification::class, 1);

        Livewire::test(ListEvents::class)->assertTableActionHidden('edit', $booked)->callTableAction('delete', $empty);
        $this->assertSoftDeleted($empty);
    }

    public function test_attendees_can_be_promoted_removed_and_exported(): void
    {
        Excel::fake();
        $user = $this->organiser();
        $event = $this->eventFor($user);
        $going = $this->attendee($event);
        $waiting = $this->attendee($event, ['waiting_status' => true]);
        $this->actingAs($user);
        $this->usePanel('organiser');

        Livewire::test(ListAttendees::class)->callTableAction('addToEvent', $waiting);
        $this->assertFalse((bool) $waiting->fresh()->waiting_status);

        Livewire::test(ListAttendees::class)->callTableAction('delete', $going);
        $this->assertSoftDeleted($going);

        Livewire::test(ListAttendees::class)->filterTable('event_id', $event->id)->callAction('export');
        Excel::assertDownloaded('attendee-list.xlsx');
    }

    public function test_documents_can_be_uploaded_and_deleted_but_scripts_are_refused(): void
    {
        Storage::fake('docs');
        $other = $this->eventFor($this->organiser());
        $user = $this->organiser();
        $event = $this->eventFor($user);
        $this->actingAs($user);
        $this->usePanel('organiser');

        Livewire::test(ManageDocuments::class)
            ->callAction('create', ['name' => 'Shell', 'file' => [UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')]])
            ->assertHasActionErrors();

        Livewire::test(ManageDocuments::class)
            ->callAction('create', ['name' => 'Not mine', 'file' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], 'event' => [$other->id]])
            ->assertHasActionErrors();
        $this->assertDatabaseCount('documents', 0);

        Livewire::test(ManageDocuments::class)
            ->callAction('create', ['name' => 'Vetting', 'file' => [UploadedFile::fake()->create('vetting.pdf', 10, 'application/pdf')], 'event' => [$event->id]])
            ->assertHasNoActionErrors();

        $document = Document::sole();
        $this->assertSame($user->id, (int) $document->user_id);
        $this->assertNotNull($document->getFirstMedia('docs'));
        $this->assertSame([$event->id], $document->event->pluck('id')->all());

        Livewire::test(ManageDocuments::class)->callTableAction('delete', $document);
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_the_profile_can_be_updated(): void
    {
        $this->actingAs($user = $this->organiser());
        $this->usePanel('organiser');

        Livewire::test(OrganisationProfile::class)
            ->fillForm(['org' => 'Renamed', 'garda_vetting' => 1, 'public_liability_insurance' => 0, 'indemnity_insurance' => 0])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('organisers', ['user_id' => $user->id, 'org' => 'Renamed', 'garda_vetting' => true]);
    }
}

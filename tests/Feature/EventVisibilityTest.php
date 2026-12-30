<?php

namespace Tests\Feature;

use App\Filament\Organiser\Resources\EventResource\Pages\EditEvent;
use App\Livewire\BookingPanel;
use App\Models\Setting;
use Livewire\Livewire;

class EventVisibilityTest extends PanelTestCase
{
    public function test_the_visibility_choice_is_saved_and_loaded(): void
    {
        $this->admin();
        $user = $this->organiser();
        $event = $this->eventFor($user);
        $this->actingAs($user);
        $this->usePanel('organiser');

        $edit = fn () => Livewire::test(EditEvent::class, ['record' => $event->id]);

        $edit()->assertFormSet(['visibility' => 'public'])
            ->fillForm(['visibility' => 'external'])->call('save')
            ->assertHasFormErrors(['external_booking_url' => 'required']);

        $edit()->fillForm(['visibility' => 'external', 'external_booking_url' => 'https://example.com/book'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertTrue((bool) $event->fresh()->is_external_booking);
        $this->assertFalse((bool) $event->fresh()->is_private);
        $this->assertSame('https://example.com/book', $event->fresh()->external_booking_url);

        $edit()->assertFormSet(['visibility' => 'external'])
            ->fillForm(['visibility' => 'private'])->call('save')->assertHasNoFormErrors();
        $this->assertTrue((bool) $event->fresh()->is_private);
        $this->assertFalse((bool) $event->fresh()->is_external_booking);
        $this->assertNull($event->fresh()->external_booking_url);
    }

    public function test_the_waiting_list_can_be_disabled_on_limited_events(): void
    {
        $this->admin();
        $user = $this->organiser();
        $event = $this->eventFor($user, ['limited' => 1, 'attendees' => 1]);
        $this->attendee($event);
        Setting::forceCreate(['setting_name' => 'booking_start_date', 'setting_value' => json_encode('2026-01-01')]);
        $this->actingAs($user);
        $this->usePanel('organiser');

        Livewire::test(EditEvent::class, ['record' => $event->id])
            ->fillForm(['disable_waiting_list' => true])->call('save')->assertHasNoFormErrors();
        $this->assertTrue((bool) $event->fresh()->disable_waiting_list);

        Livewire::test(BookingPanel::class, ['event' => $event->fresh()->loadCount('booked')])
            ->assertSee('This event is fully booked');

        Livewire::test(EditEvent::class, ['record' => $event->id])
            ->fillForm(['limited' => false])->call('save')->assertHasNoFormErrors();
        $this->assertFalse((bool) $event->fresh()->disable_waiting_list);
    }
}

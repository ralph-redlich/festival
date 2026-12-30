<?php

namespace App\Services;

use App\Jobs\EventCancelledNotification;
use App\Jobs\MessageEmailToAttendees;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\User;
use App\Notifications\EventSubmitted;
use Carbon\Carbon;
use Illuminate\Support\Str;

class EventService
{
    public const STATUSES = [
        'draft' => 'Draft',
        'pending' => 'Pending',
        'published' => 'Published',
        'cancelled' => 'Cancelled',
        'archived' => 'Archived',
    ];

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'published' => 'success',
            'pending' => 'info',
            'draft' => 'warning',
            'cancelled' => 'danger',
            default => 'gray',
        };
    }

    public static function slug(string $name): string
    {
        return rand(1001, 9999).'-'.Str::slug($name);
    }

    public static function notifyAdmin(Event $event): void
    {
        User::where('email', config('festival.admin_email'))->first()?->notify(new EventSubmitted($event));
    }

    public static function cancel(Event $event): void
    {
        $event->update(['status' => 'cancelled']);

        foreach ($event->attendee()->get() as $attendee) {
            EventCancelledNotification::dispatch($event, $attendee);
        }
    }

    public static function delete(Event $event): void
    {
        if ($event->status === 'cancelled') {
            // Quietly: the observer would otherwise promote the waiting list of a cancelled event and email them.
            Attendee::withTrashed()->where('event_id', $event->id)->get()->each->forceDeleteQuietly();
        }

        $event->delete();
    }

    /**
     * @return int the number of addresses the message was queued for
     */
    public static function messageAttendees(Event $event, string $subject, string $body): int
    {
        $recipients = $event->booked()->where('email', '!=', '')->select('email')->distinct()->get()->toArray();

        $message = [
            'subject' => $subject,
            'message' => $body,
            'event' => $event->name,
            'date' => $event->start_date.' at '.Carbon::parse($event->start_time)->format('H:i'),
        ];

        foreach ($recipients as $recipient) {
            MessageEmailToAttendees::dispatch($recipient, $message);
        }

        return count($recipients);
    }
}

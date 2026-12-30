<?php

namespace App\Services;

use App\Models\Attendee;
use Illuminate\Support\Facades\Mail;

class AttendeeService
{
    /** Move someone from the waiting list onto the event and tell them. */
    public static function promote(Attendee $attendee): void
    {
        $attendee->update(['waiting_status' => false]);

        Mail::send('email.waiting-registration', ['attendee' => $attendee], function ($m) use ($attendee) {
            $m->from(config('festival.admin_email'), 'Kerry Fest Admins');
            $m->to($attendee->email, $attendee->name)->subject('Event registration');
        });
    }
}

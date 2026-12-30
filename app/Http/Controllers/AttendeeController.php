<?php

namespace App\Http\Controllers;

class AttendeeController extends Controller
{
    public function bookings()
    {
        return view('attendee.bookings');
    }
}

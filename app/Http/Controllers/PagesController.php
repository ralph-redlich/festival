<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Setting;
use App\Models\Venue;
use App\Services\FestivalService;

class PagesController extends Controller
{
    public function home()
    {
        $events = Event::with('venue')->orderBy('start_date', 'asc')->get();
        $towns = Venue::has('event')->select('id', 'town')->get();
        $target = [
            'teens' => 'Teens',
            'young' => 'Young adults',
            'older' => 'Older adults',
            'family' => 'Family',
            'workplace' => 'Workplace',
        ];

        $start_date = FestivalService::festival_start_date();
        $end_date = FestivalService::festival_end_date();

        return view('pages.home', compact('events', 'towns', 'target', 'start_date', 'end_date'));
    }

    public function events()
    {
        $booking_start_date = json_decode(Setting::where('setting_name', 'booking_start_date')->first()->setting_value);

        return view('pages.events', compact('booking_start_date'));
    }

    public function booking_cancellation($uuid)
    {
        $booking = Booking::where('long_id', $uuid)->with('event', 'event.venue')->first();

        return view('pages.booking-cancellation', compact('booking'));
    }
}

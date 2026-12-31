<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Setting;
use App\Models\Venue;
use App\Services\FestivalService;
use Carbon\Carbon;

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

        $upcoming = FestivalService::upcomingDates();
        $last_year = FestivalService::lastEditionYear();
        $next_year = $upcoming ? Carbon::parse($upcoming['start'])->year : $last_year + 1;
        $programme = FestivalService::latestProgramme();

        return view('pages.'.FestivalService::homepage(), compact(
            'events', 'towns', 'target', 'start_date', 'end_date', 'upcoming', 'last_year', 'next_year', 'programme',
        ));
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

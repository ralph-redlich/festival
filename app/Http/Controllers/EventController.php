<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Support\Facades\Auth;

/** The public event pages. Creating and managing events happens in the Filament panels. */
class EventController extends Controller
{
    public function showBySlug($slug)
    {
        $event = Event::where('slug', $slug)->withCount('booked')->firstOrFail();

        return view('event.show', compact('event'));
    }

    public function preview($slug)
    {
        $event = Event::where('slug', $slug)->withCount('attendee')->firstOrFail();

        abort_unless(Auth::user()->can('view', $event), 403);

        return view('event.preview', compact('event'));
    }
}

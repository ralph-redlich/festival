<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\AttendeeResource;
use App\Filament\Admin\Resources\EventResource;
use App\Filament\Admin\Resources\OrganiserResource;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\Organiser;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FestivalStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $year = now()->year;

        return [
            Stat::make('Organisers registered', Organiser::count())
                ->description(Organiser::whereYear('created_at', $year)->count()." in {$year}")
                ->url(OrganiserResource::getUrl()),
            Stat::make('Events added', Event::count())
                ->description(Event::whereYear('start_date', $year)->count()." taking place in {$year}")
                ->url(EventResource::getUrl()),
            Stat::make('Attendees registered', Attendee::count())
                ->url(AttendeeResource::getUrl()),
        ];
    }
}

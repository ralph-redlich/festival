<?php

namespace App\Filament\Organiser\Resources\AttendeeResource\Pages;

use App\Exports\AttendeeExport;
use App\Filament\Organiser\Resources\AttendeeResource;
use App\Models\Event;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;

class ListAttendees extends ListRecords
{
    protected static string $resource = AttendeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(fn () => $this->selectedEventId() ? 'Export event attendees' : 'Export all attendees')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(function () {
                    // Always start from the organiser's own events, whatever the filter state says.
                    $events = Event::where('user_id', auth()->id())
                        ->when($this->selectedEventId(), fn ($query, $id) => $query->whereKey($id))
                        ->pluck('id')
                        ->all();

                    return Excel::download(new AttendeeExport($events), 'attendee-list.xlsx');
                }),
        ];
    }

    private function selectedEventId(): ?int
    {
        return (int) ($this->tableFilters['event_id']['value'] ?? 0) ?: null;
    }
}

<?php

namespace App\Filament\Admin\Resources\EventResource\Pages;

use App\Exports\EventExport;
use App\Filament\Admin\Resources\EventResource;
use App\Models\Event;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;

class ListEvents extends ListRecords
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export listed events')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn () => Excel::download(new EventExport($this->getFilteredSortedTableQuery()->get()), 'events-export.xlsx')),
            Action::make('exportAll')
                ->label('Export all events')
                ->color('gray')
                ->action(fn () => Excel::download(new EventExport(Event::with('venue', 'user.organiser')->get()), 'all-events-export.xlsx')),
        ];
    }
}

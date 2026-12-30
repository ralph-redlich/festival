<?php

namespace App\Filament\Admin\Resources\OrganiserResource\Pages;

use App\Exports\OrganisersExport;
use App\Filament\Admin\Resources\OrganiserResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;

class ListOrganisers extends ListRecords
{
    protected static string $resource = OrganiserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export list')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn () => Excel::download(
                    new OrganisersExport($this->getFilteredTableQuery()->pluck('id')->all()),
                    'organisers-list.xlsx',
                )),
            CreateAction::make()->label('Add new organiser'),
        ];
    }
}

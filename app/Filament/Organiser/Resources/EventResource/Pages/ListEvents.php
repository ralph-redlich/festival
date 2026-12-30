<?php

namespace App\Filament\Organiser\Resources\EventResource\Pages;

use App\Filament\Organiser\Resources\EventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEvents extends ListRecords
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add new event')];
    }
}

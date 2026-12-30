<?php

namespace App\Filament\Admin\Resources\EventResource\Pages;

use App\Filament\Admin\Resources\EventResource;
use App\Services\EventService;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    public function getSubheading(): ?string
    {
        return $this->getRecord()->status === 'published'
            ? 'This event is live. If you change the date, time or location, let the organiser and registered attendees know.'
            : null;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($data['name'] !== $this->getRecord()->name) {
            $data['slug'] = EventService::slug($data['name']);
        }

        return $data;
    }
}

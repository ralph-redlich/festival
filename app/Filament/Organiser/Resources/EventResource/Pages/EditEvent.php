<?php

namespace App\Filament\Organiser\Resources\EventResource\Pages;

use App\Filament\Organiser\Resources\EventResource;
use App\Services\EventService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    protected bool $submitting = false;

    public function getSubheading(): ?string
    {
        return $this->getRecord()->status === 'published'
            ? 'This event is live. If you change the date, time or location, let the festival organisers and your attendees know.'
            : null;
    }

    public function submit(): void
    {
        $this->submitting = true;
        $this->save();
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('submit')
                ->label('Save changes and submit')
                ->visible(fn () => $this->getRecord()->status !== 'published')
                ->action('submit'),
            $this->getSaveFormAction()->color(fn () => $this->getRecord()->status === 'published' ? 'primary' : 'gray'),
            $this->getCancelFormAction(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($data['name'] !== $this->getRecord()->name) {
            $data['slug'] = EventService::slug($data['name']);
        }

        if ($this->submitting && $this->getRecord()->status !== 'published') {
            $data['status'] = 'pending';
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->submitting) {
            EventService::notifyAdmin($this->getRecord());
        }
    }
}

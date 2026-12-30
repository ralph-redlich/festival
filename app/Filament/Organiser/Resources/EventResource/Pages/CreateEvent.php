<?php

namespace App\Filament\Organiser\Resources\EventResource\Pages;

use App\Filament\Organiser\Resources\EventResource;
use App\Services\EventService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    protected static bool $canCreateAnother = false;

    protected bool $asDraft = false;

    public function getSubheading(): ?string
    {
        return 'Each event is submitted separately.';
    }

    public function saveDraft(): void
    {
        $this->asDraft = true;
        $this->create();
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()->label('Submit event'),
            Action::make('saveDraft')->label('Save draft')->color('gray')->action('saveDraft'),
            $this->getCancelFormAction(),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [
            ...$data,
            'slug' => EventService::slug($data['name']),
            'user_id' => auth()->id(),
            'covid' => 'na',
            'status' => $this->asDraft ? 'draft' : 'pending',
        ];
    }

    protected function afterCreate(): void
    {
        if (! $this->asDraft) {
            EventService::notifyAdmin($this->getRecord());
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->asDraft
            ? "Event saved. Don't forget to submit it once it is complete."
            : "Thank you for submitting your event. We'll review it shortly.";
    }

    protected function getRedirectUrl(): string
    {
        return EventResource::getUrl();
    }
}

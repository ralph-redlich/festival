<?php

namespace App\Filament\Admin\Resources\EventResource\Pages;

use App\Filament\Admin\Resources\EventResource;
use App\Models\Event;
use App\Notifications\EventDocumentRequest;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewEvent extends ViewRecord
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EventResource::publishAction(),
            EventResource::unpublishAction(),
            Action::make('requestDocuments')
                ->label('Request documents')
                ->icon(Heroicon::OutlinedPaperClip)
                ->color('gray')
                ->visible(fn (Event $record) => (bool) $record->user)
                ->modalSubmitActionLabel('Send')
                ->schema([Textarea::make('message')->label('Which documents are required?')->rows(5)->required()])
                ->action(fn (Event $record, array $data) => $record->user->notify(new EventDocumentRequest($record, $data['message'])))
                ->successNotificationTitle('Request sent to the organiser'),
            EditAction::make(),
            EventResource::deleteAction()->successRedirectUrl(EventResource::getUrl()),
        ];
    }
}

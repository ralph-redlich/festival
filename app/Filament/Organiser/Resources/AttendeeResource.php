<?php

namespace App\Filament\Organiser\Resources;

use App\Filament\Organiser\Resources\AttendeeResource\Pages;
use App\Filament\Tables\AttendeeColumns;
use App\Models\Attendee;
use App\Services\AttendeeService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AttendeeResource extends Resource
{
    protected static ?string $model = Attendee::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('event', fn (Builder $query) => $query->where('user_id', auth()->id()));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('event'))
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No attendees registered yet')
            ->columns(AttendeeColumns::make())
            ->filters([
                SelectFilter::make('event_id')
                    ->label('Event')
                    ->relationship('event', 'name', fn (Builder $query) => $query->where('user_id', auth()->id())->orderBy('name')),
            ])
            ->recordActions([
                Action::make('addToEvent')
                    ->label('Add to event')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->visible(fn (Attendee $record) => (bool) $record->waiting_status)
                    ->requiresConfirmation()
                    ->modalDescription("Adding extra people may take you over your event's limit. They will be emailed.")
                    ->action(fn (Attendee $record) => AttendeeService::promote($record))
                    ->successNotificationTitle('Added to the event'),
                DeleteAction::make()
                    ->label(fn (Attendee $record) => $record->waiting_status ? 'Delete' : 'Unregister')
                    ->modalDescription(fn (Attendee $record) => $record->waiting_status
                        ? 'Remove this person from the waiting list?'
                        : 'Remove this person from the event? On a full event the next person on the waiting list is added and emailed.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAttendees::route('/')];
    }
}

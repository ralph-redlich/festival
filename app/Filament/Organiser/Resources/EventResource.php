<?php

namespace App\Filament\Organiser\Resources;

use App\Filament\Forms\EventForm;
use App\Filament\Organiser\Resources\EventResource\Pages;
use App\Filament\Tables\EventColumns;
use App\Models\Event;
use App\Services\EventService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    /** Organisers only ever see and resolve their own events. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(EventForm::components(festivalDatesOnly: true));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('venue')->withCount('attendee', 'booked', 'waiting'))
            ->defaultSort('start_date', 'desc')
            ->emptyStateHeading('No events created')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->limit(40)
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->iconPosition('after')
                    ->tooltip('Preview event page')
                    ->url(fn (Event $record) => route('event.preview', $record->slug), shouldOpenInNewTab: true),
                EventColumns::date(),
                EventColumns::venue(),
                EventColumns::attendance(),
                EventColumns::status()->tooltip(fn (Event $record) => $record->status === 'pending' ? 'The event is awaiting approval' : null),
            ])
            ->filters([
                SelectFilter::make('year')
                    ->options(fn () => collect(range(now()->year + 1, 2022))->mapWithKeys(fn ($year) => [$year => $year])->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $year) => $q->whereYear('start_date', $year))),
                SelectFilter::make('status')->options(EventService::STATUSES),
            ])
            ->recordActions([
                Action::make('message')
                    ->label('Message attendees')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->iconButton()
                    ->visible(fn (Event $record) => $record->booked_count > 0)
                    ->modalHeading(fn (Event $record) => "Message all attendees of {$record->name}")
                    ->modalDescription('Only send messages about this event. No advertising, fundraising requests or paid services.')
                    ->modalSubmitActionLabel('Send message')
                    ->schema([
                        TextInput::make('subject')->required()->maxLength(255),
                        Textarea::make('message')->required()->rows(6),
                    ])
                    ->action(function (Event $record, array $data) {
                        $count = EventService::messageAttendees($record, $data['subject'], $data['message']);

                        Notification::make()->title("Message queued for {$count} recipient(s)")->success()->send();
                    }),
                EditAction::make()->iconButton(),
                Action::make('cancel')
                    ->label('Cancel event')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('warning')
                    ->iconButton()
                    ->visible(fn (Event $record) => $record->status === 'published')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Event $record) => "Cancel {$record->name}?")
                    ->modalDescription('All registered attendees will be emailed. This cannot be undone.')
                    ->modalSubmitActionLabel('Cancel the event')
                    ->modalCancelActionLabel('Keep the event')
                    ->action(fn (Event $record) => EventService::cancel($record))
                    ->successNotificationTitle('The event has been cancelled'),
                DeleteAction::make()->iconButton()->using(function (Event $record) {
                    EventService::delete($record);

                    return true;
                }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvents::route('/'),
            'create' => Pages\CreateEvent::route('/create'),
            'edit' => Pages\EditEvent::route('/{record}/edit'),
        ];
    }
}

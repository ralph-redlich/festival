<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EventResource\Pages;
use App\Filament\Admin\Resources\EventResource\RelationManagers\DocumentsRelationManager;
use App\Filament\Forms\EventForm;
use App\Filament\Tables\EventColumns;
use App\Models\Event;
use App\Models\Organiser;
use App\Services\EventService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components(EventForm::components(festivalDatesOnly: false));
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Event details')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => EventService::statusColor($state)),
                TextEntry::make('start_date')->label('Date')->date('D j M Y'),
                TextEntry::make('time')->getStateUsing(fn (Event $record) => EventColumns::timeRange($record)),
                TextEntry::make('organiser_name')
                    ->label('Organiser')
                    ->getStateUsing(fn (Event $record) => collect([$record->user?->name, $record->user?->organiser?->org])->filter()->implode(' @ ')),
                TextEntry::make('venue_name')
                    ->label('Venue')
                    ->getStateUsing(fn (Event $record) => $record->type === 'online' ? 'Online event' : $record->venue?->name)
                    ->placeholder('No venue'),
                TextEntry::make('type')->label('Environment')->formatStateUsing(fn (string $state) => ucfirst($state)),
                TextEntry::make('description')->html()->columnSpanFull(),
                SpatieMediaLibraryImageEntry::make('cover')->label('Cover photo')->collection('cover'),
                TextEntry::make('target_groups')
                    ->label('Target group')
                    ->badge()
                    ->getStateUsing(fn (Event $record) => array_map(fn ($key) => EventForm::TARGETS[$key] ?? $key, EventForm::decode($record->target)))
                    ->placeholder('Not set'),
                TextEntry::make('visibility')
                    ->getStateUsing(fn (Event $record) => EventForm::VISIBILITIES[EventForm::visibility($record)]),
                TextEntry::make('external_booking_url')
                    ->label('Booking page')
                    ->visible(fn (Event $record) => (bool) $record->is_external_booking),
                TextEntry::make('spaces')
                    ->label('Limited spaces')
                    ->getStateUsing(fn (Event $record) => $record->limited ? "Yes, {$record->attendees} spaces".($record->disable_waiting_list ? ', no waiting list' : '') : 'No limit set'),
                TextEntry::make('phone')->label('Contact phone')->placeholder('Not set'),
                TextEntry::make('leader_name')->label('Facilitator')->placeholder('Not set'),
                TextEntry::make('leader_email')->label('Facilitator email')->placeholder('Not set'),
                TextEntry::make('leader_phone')->label('Facilitator phone')->placeholder('Not set'),
                TextEntry::make('created_at')->label('Submitted at')->dateTime('j M Y H:i'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('venue', 'user.organiser')->withCount('booked', 'waiting'))
            ->defaultSort('start_date', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->limit(40)->tooltip(fn (Event $record) => $record->name),
                EventColumns::date(),
                TextColumn::make('user.organiser.name')
                    ->label('Organiser')
                    ->description(fn (Event $record) => $record->user?->organiser?->org)
                    ->url(fn (Event $record) => $record->user?->organiser
                        ? OrganiserResource::getUrl('view', ['record' => $record->user->organiser])
                        : null),
                EventColumns::venue(),
                EventColumns::attendance(),
                EventColumns::status(),
            ])
            ->filters([
                SelectFilter::make('year')
                    ->options(fn () => collect(range(now()->year + 1, 2022))->mapWithKeys(fn ($year) => [$year => $year])->all())
                    ->default(now()->year)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $year) => $q->whereYear('start_date', $year))),
                SelectFilter::make('status')->options(EventService::STATUSES),
                SelectFilter::make('user_id')
                    ->label('Organiser')
                    ->searchable()
                    ->options(fn () => Organiser::whereNotNull('user_id')->has('events')->orderBy('name')->get()
                        ->mapWithKeys(fn (Organiser $organiser) => [$organiser->user_id => "{$organiser->name} - {$organiser->org}"])
                        ->all()),
            ])
            ->recordActions([
                self::publishAction()->iconButton(),
                self::unpublishAction()->iconButton(),
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                self::deleteAction()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('changeStatus')
                        ->label('Change status')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->modalDescription('This only changes the status. No emails are sent to attendees.')
                        ->schema([Select::make('status')->options(EventService::STATUSES)->required()])
                        ->action(fn (Collection $records, array $data) => $records->each->update(['status' => $data['status']]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('delete')
                        ->label('Delete selected')
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('Events with attendees are skipped unless cancelled. Deleting a cancelled event also removes its registrations.')
                        ->action(function (Collection $records) {
                            $deletable = $records->filter(fn (Event $event) => auth()->user()->can('delete', $event));
                            $deletable->each(fn (Event $event) => EventService::delete($event));

                            $skipped = $records->count() - $deletable->count();

                            Notification::make()
                                ->title("{$deletable->count()} deleted".($skipped ? ", {$skipped} skipped because they have attendees" : ''))
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function publishAction(): Action
    {
        return Action::make('publish')
            ->label('Approve and publish')
            ->icon(Heroicon::OutlinedArrowUpCircle)
            ->color('success')
            ->visible(fn (Event $record) => in_array($record->status, ['draft', 'pending']))
            ->action(fn (Event $record) => $record->update(['status' => 'published']))
            ->successNotificationTitle('The event has been approved');
    }

    public static function unpublishAction(): Action
    {
        return Action::make('unpublish')
            ->label('Unpublish')
            ->icon(Heroicon::OutlinedArrowDownCircle)
            ->color('warning')
            ->visible(fn (Event $record) => $record->status === 'published')
            ->requiresConfirmation()
            ->action(fn (Event $record) => $record->update(['status' => 'pending']))
            ->successNotificationTitle('The event has been set to pending');
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription(fn (Event $record) => $record->status === 'cancelled'
                ? 'By removing a cancelled event you will also remove any registered attendees.'
                : 'Do you wish to delete the event completely?')
            ->using(function (Event $record) {
                EventService::delete($record);

                return true;
            });
    }

    public static function getRelations(): array
    {
        return [DocumentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvents::route('/'),
            'view' => Pages\ViewEvent::route('/{record}'),
            'edit' => Pages\EditEvent::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AttendeeResource\Pages;
use App\Filament\Tables\AttendeeColumns;
use App\Models\Attendee;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AttendeeResource extends Resource
{
    protected static ?string $model = Attendee::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('event'))
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No attendees registered yet')
            ->columns([
                ...AttendeeColumns::make(),
                TextColumn::make('opt_in')->label('Contact me')->getStateUsing(fn (Attendee $record) => $record->opt_in ? 'Yes' : 'No'),
            ])
            ->filters([
                SelectFilter::make('event_id')
                    ->label('Event')
                    ->relationship('event', 'name', fn ($query) => $query->orderBy('name'))
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->name} - {$record->start_date}")
                    ->searchable()
                    ->preload(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAttendees::route('/')];
    }
}

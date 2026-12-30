<?php

namespace App\Filament\Tables;

use App\Models\Attendee;
use Filament\Tables\Columns\TextColumn;

class AttendeeColumns
{
    public static function make(): array
    {
        return [
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('email')->searchable()->description(fn (Attendee $record) => $record->phone),
            TextColumn::make('event.name')->label('Event')->wrap()->placeholder('Deleted event'),
            TextColumn::make('waiting_status')
                ->label('Status')
                ->badge()
                ->getStateUsing(fn (Attendee $record) => $record->waiting_status ? 'Waiting list' : 'Attendee')
                ->color(fn (string $state) => $state === 'Waiting list' ? 'warning' : 'success'),
            TextColumn::make('created_at')->label('Registered on')->dateTime('j M Y H:i')->sortable(),
        ];
    }
}

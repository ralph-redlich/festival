<?php

namespace App\Filament\Tables;

use App\Models\Event;
use App\Services\EventService;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;

/** Columns shared by the admin and organiser event lists. */
class EventColumns
{
    public static function date(): TextColumn
    {
        return TextColumn::make('start_date')
            ->label('Date & time')
            ->date('D j M Y')
            ->sortable()
            ->description(fn (Event $record) => self::timeRange($record));
    }

    public static function timeRange(Event $event): string
    {
        return collect([$event->start_time, $event->end_time])
            ->filter()
            ->map(fn ($time) => Carbon::parse($time)->format('H:i'))
            ->implode(' - ');
    }

    public static function venue(): TextColumn
    {
        return TextColumn::make('venue.name')
            ->label('Venue')
            ->getStateUsing(fn (Event $record) => $record->type === 'online' ? 'Online event' : $record->venue?->name)
            ->description(fn (Event $record) => $record->type === 'online' ? null : $record->venue?->town)
            ->placeholder('No venue');
    }

    /** Expects withCount(['booked', 'waiting']) on the query. */
    public static function attendance(): TextColumn
    {
        return TextColumn::make('attendance')
            ->label('Attendees')
            ->badge()
            ->getStateUsing(fn (Event $record) => match (true) {
                (bool) $record->is_external_booking => 'External',
                (bool) $record->is_private => 'Private',
                (bool) $record->limited => "{$record->booked_count} / {$record->attendees}",
                default => (string) $record->booked_count,
            })
            ->color(fn (Event $record) => match (true) {
                $record->is_external_booking || $record->is_private => 'gray',
                $record->limited && $record->booked_count >= $record->attendees => 'danger',
                (bool) $record->limited => 'info',
                default => 'success',
            })
            ->description(fn (Event $record) => $record->waiting_count ? "{$record->waiting_count} waiting" : null);
    }

    public static function status(): TextColumn
    {
        return TextColumn::make('status')
            ->badge()
            ->sortable()
            ->formatStateUsing(fn (string $state) => ucfirst($state))
            ->color(fn (string $state) => EventService::statusColor($state));
    }
}

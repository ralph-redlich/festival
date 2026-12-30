<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\EventResource;
use App\Filament\Tables\EventColumns;
use App\Models\Event;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingEvents extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Waiting for approval')
            ->query(Event::query()->where('status', 'pending')->with('venue', 'user.organiser')->orderBy('start_date'))
            ->emptyStateHeading('Nothing waiting for approval')
            ->columns([
                TextColumn::make('name')->wrap(),
                EventColumns::date(),
                TextColumn::make('user.organiser.org')->label('Organisation'),
                EventColumns::venue(),
            ])
            ->recordActions([
                Action::make('review')->url(fn (Event $record) => EventResource::getUrl('view', ['record' => $record])),
                EventResource::publishAction(),
            ]);
    }
}

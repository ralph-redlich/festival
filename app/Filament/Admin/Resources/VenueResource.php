<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\VenueResource\Pages;
use App\Filament\Forms\VenueFields;
use App\Models\Venue;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VenueResource extends Resource
{
    protected static ?string $model = Venue::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components(VenueFields::make());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('event'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->wrap(),
                TextColumn::make('address')
                    ->getStateUsing(fn (Venue $record) => collect([$record->address1, $record->street])->filter()->implode(', '))
                    ->wrap(),
                TextColumn::make('town')->searchable()->sortable()->description(fn (Venue $record) => $record->county),
                TextColumn::make('event_count')->label('Events assigned')->sortable(),
            ])
            ->recordActions([
                EditAction::make()->modalDescription('If events use this venue, make sure attendees hear about changes.'),
                DeleteAction::make()->visible(fn (Venue $record) => $record->event_count === 0),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageVenues::route('/')];
    }
}

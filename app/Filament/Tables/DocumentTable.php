<?php

namespace App\Filament\Tables;

use App\Models\Document;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DocumentTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('event', 'media'))
            ->defaultSort('documents.created_at', 'desc')
            ->emptyStateHeading('No documents uploaded')
            ->columns([
                TextColumn::make('name')->searchable()->wrap(),
                TextColumn::make('event.name')->label('Events')->listWithLineBreaks()->bulleted()->placeholder('None'),
                TextColumn::make('created_at')->label('Uploaded at')->dateTime('j M Y H:i')->sortable(),
            ])
            ->recordActions([
                Action::make('preview')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Document $record) => $record->getFirstMediaUrl('docs') ?: null)
                    ->openUrlInNewTab()
                    ->visible(fn (Document $record) => (bool) $record->getFirstMedia('docs')),
                DeleteAction::make()->using(function (Document $record) {
                    $record->event()->detach();

                    return $record->delete();
                }),
            ]);
    }
}

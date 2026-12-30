<?php

namespace App\Filament\Admin\Resources\OrganiserResource\RelationManagers;

use App\Filament\Tables\DocumentTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return DocumentTable::configure($table);
    }
}

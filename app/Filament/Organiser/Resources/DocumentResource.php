<?php

namespace App\Filament\Organiser\Resources;

use App\Filament\Organiser\Resources\DocumentResource\Pages;
use App\Filament\Tables\DocumentTable;
use App\Models\Document;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')
                ->label('Name of the document')
                ->placeholder('Garda vetting for John Smith')
                ->required()
                ->maxLength(255),
            SpatieMediaLibraryFileUpload::make('file')
                ->collection('docs')
                ->disk('docs')
                ->visibility('public')
                // Files land in the public folder, so only document and image types are allowed.
                ->acceptedFileTypes([
                    'application/pdf',
                    'image/png',
                    'image/jpeg',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.oasis.opendocument.text',
                ])
                ->nestedRecursiveRules(['extensions:pdf,png,jpg,jpeg,doc,docx,odt'])
                ->maxSize(10240)
                ->required()
                ->helperText('PDF, Word, ODT, PNG or JPG, up to 10MB.'),
            Select::make('event')
                ->label('Related events')
                ->relationship('event', 'name', fn (Builder $query) => $query->where('user_id', auth()->id())->orderBy('name'))
                ->multiple()
                ->preload()
                ->helperText('Linking documents helps us verify and approve your events faster.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return DocumentTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageDocuments::route('/')];
    }
}

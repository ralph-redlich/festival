<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\OrganiserResource\Pages;
use App\Filament\Admin\Resources\OrganiserResource\RelationManagers\DocumentsRelationManager;
use App\Filament\Forms\OrganiserFields;
use App\Models\Organiser;
use App\Notifications\AccountActivation;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class OrganiserResource extends Resource
{
    protected static ?string $model = Organiser::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    private const STATUSES = ['pending' => 'Pending', 'activated' => 'Activated', 'disabled' => 'Disabled'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contact')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label("Organiser's name")->required()->maxLength(255),
                TextInput::make('email')->email()->required()->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->validationMessages(['unique' => 'Organiser with this email already exists']),
                TextInput::make('phone')->tel()->required()->maxLength(255),
                TextInput::make('org')->label('Company / organisation')->required()->maxLength(255),
                Select::make('hear_about')->label('Where did they hear about us?')->options(array_combine(
                    $options = ['Social media', 'Radio', 'Newspaper', 'Other event organiser', 'Committee member', 'Other'],
                    $options,
                )),
                Textarea::make('events')->label('Proposed events')->rows(3)->columnSpanFull(),
            ]),
            Section::make('Address')->columns(2)->columnSpanFull()->schema([
                TextInput::make('address1')->label('Address'),
                TextInput::make('street'),
                TextInput::make('town'),
                TextInput::make('county'),
                TextInput::make('eircode'),
            ]),
            ...OrganiserFields::compliance(),
            OrganiserFields::online(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $yesNo = fn (string $name, string $label) => TextEntry::make($name)
            ->label($label)
            ->getStateUsing(fn (Organiser $record) => $record->{$name} ? 'Yes' : 'No');

        $optional = fn (string $name, string $label) => TextEntry::make($name)->label($label)->placeholder('N/A');

        return $schema->components([
            Section::make('Organiser information')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('name'),
                $optional('org', 'Organisation'),
                TextEntry::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => self::statusColor($state)),
                TextEntry::make('email')->copyable(),
                TextEntry::make('phone'),
                $optional('hear_about', 'Heard about us from'),
                $yesNo('garda_vetting', 'Garda vetting'),
                $yesNo('indemnity_insurance', 'Professional indemnity insurance'),
                $yesNo('public_liability_insurance', 'Public liability insurance'),
                TextEntry::make('address')
                    ->getStateUsing(fn (Organiser $record) => collect([$record->address1, $record->street, $record->town, $record->county, $record->eircode])->filter()->implode(', '))
                    ->placeholder('N/A')
                    ->columnSpanFull(),
                $optional('events', 'Proposed events')->columnSpanFull(),
                $optional('website', 'Website'),
                $optional('facebook', 'Facebook'),
                $optional('twitter', 'Twitter'),
                $optional('instagram', 'Instagram'),
                $optional('linkedin', 'LinkedIn'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('events'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('org')->label('Organisation')->searchable()->sortable()->wrap(),
                TextColumn::make('email')->searchable()->description(fn (Organiser $record) => $record->phone),
                TextColumn::make('events_count')->label('Events')->sortable(),
                TextColumn::make('created_at')->label('Registered')->date('j M Y')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => self::statusColor($state)),
            ])
            ->filters([
                SelectFilter::make('year')
                    ->label('Registration year')
                    ->options(fn () => collect(range(now()->year, 2022))->mapWithKeys(fn ($year) => [$year => $year])->all())
                    ->default(now()->year)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $year) => $q->whereYear('created_at', $year))),
                SelectFilter::make('status')->options(self::STATUSES),
                Filter::make('noEvents')->label('Organisers with no events')->toggle()
                    ->query(fn (Builder $query) => $query->doesntHave('events')),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    self::resendAction(),
                    self::disableAction(),
                    self::enableAction(),
                    DeleteAction::make()->visible(fn (Organiser $record) => $record->status === 'pending'),
                ]),
            ])
            ->checkIfRecordIsSelectableUsing(fn (Organiser $record) => $record->status === 'pending')
            ->toolbarActions([
                BulkAction::make('delete')
                    ->label('Delete selected')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->where('status', 'pending')->each->delete())
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function resendAction(): Action
    {
        return Action::make('resendActivation')
            ->label('Re-send activation email')
            ->icon(Heroicon::OutlinedEnvelope)
            ->visible(fn (Organiser $record) => $record->status === 'pending')
            ->requiresConfirmation()
            ->action(fn (Organiser $record) => $record->notify(new AccountActivation($record)))
            ->successNotificationTitle('Activation email sent');
    }

    public static function disableAction(): Action
    {
        return Action::make('disable')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (Organiser $record) => $record->status === 'activated')
            ->requiresConfirmation()
            ->action(fn (Organiser $record) => $record->update(['status' => 'disabled']))
            ->successNotificationTitle('Organiser disabled');
    }

    public static function enableAction(): Action
    {
        return Action::make('enable')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Organiser $record) => $record->status === 'disabled')
            ->requiresConfirmation()
            ->action(fn (Organiser $record) => $record->update(['status' => 'activated']))
            ->successNotificationTitle('Organiser enabled');
    }

    private static function statusColor(string $status): string
    {
        return match ($status) {
            'activated' => 'success',
            'disabled' => 'danger',
            default => 'gray',
        };
    }

    public static function getRelations(): array
    {
        return [DocumentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrganisers::route('/'),
            'create' => Pages\CreateOrganiser::route('/create'),
            'view' => Pages\ViewOrganiser::route('/{record}'),
        ];
    }
}

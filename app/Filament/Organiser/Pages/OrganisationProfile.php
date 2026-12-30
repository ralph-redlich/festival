<?php

namespace App\Filament\Organiser\Pages;

use App\Filament\Forms\OrganiserFields;
use App\Models\Organiser;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class OrganisationProfile extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Organisation profile';

    protected static ?string $slug = 'profile';

    protected string $view = 'filament.form-page';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Organiser::where('user_id', auth()->id())->exists();
    }

    public function mount(): void
    {
        $this->form->fill($this->organiser()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Organisation')->columns(2)->schema([
                TextInput::make('org')->label('Company / organisation')->required()->maxLength(255),
                TextInput::make('phone')->label('Phone number')->tel()->required()->maxLength(255),
            ]),
            ...OrganiserFields::compliance(),
            OrganiserFields::online(),
        ]);
    }

    public function save(): void
    {
        $this->organiser()->update($this->form->getState());

        Notification::make()->title('Your profile information has been updated')->success()->send();
    }

    private function organiser(): Organiser
    {
        return Organiser::where('user_id', auth()->id())->firstOrFail();
    }
}

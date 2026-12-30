<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\TextInput;

class VenueFields
{
    public static function make(): array
    {
        return [
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('address1')->label('Address')->maxLength(255),
            TextInput::make('street')->maxLength(255),
            TextInput::make('town')->required()->maxLength(50),
            TextInput::make('eircode')->label('Eircode')->required()->maxLength(10),
            TextInput::make('website')->url()->maxLength(255),
        ];
    }
}

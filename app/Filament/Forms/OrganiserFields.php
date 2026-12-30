<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

/** Fields shared by the admin organiser form and the organiser's own profile. */
class OrganiserFields
{
    public static function compliance(): array
    {
        return [
            Section::make('Vetting and insurance')->columns(3)->columnSpanFull()->schema([
                self::yesNo('garda_vetting', 'Garda vetting')
                    ->helperText('Needed for events with children or vulnerable adults.'),
                self::yesNo('public_liability_insurance', 'Public liability insurance'),
                self::yesNo('indemnity_insurance', 'Professional indemnity insurance'),
            ]),
        ];
    }

    public static function online(): Section
    {
        return Section::make('Online details')->columns(2)->columnSpanFull()->schema(
            collect(['website' => 'Website', 'facebook' => 'Facebook page', 'twitter' => 'Twitter', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn'])
                ->map(fn (string $label, string $name) => TextInput::make($name)->label($label)->url()->maxLength(255))
                ->values()
                ->all(),
        );
    }

    private static function yesNo(string $name, string $label): Radio
    {
        return Radio::make($name)
            ->label($label)
            ->options([1 => 'Yes', 0 => 'No'])
            ->formatStateUsing(fn ($state) => (int) (bool) $state)
            ->required();
    }
}

<?php

namespace App\Filament\Admin\Resources\OrganiserResource\Pages;

use App\Filament\Admin\Resources\OrganiserResource;
use App\Models\User;
use App\Notifications\AccountActivation;
use App\Notifications\ApplicationSubmitted;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateOrganiser extends CreateRecord
{
    protected static string $resource = OrganiserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['slug'] = rand(1001, 9999).'-'.Str::slug($data['name']);
        $data['eircode'] = strtoupper($data['eircode'] ?? '');
        $data['status'] = 'pending';

        return $data;
    }

    protected function afterCreate(): void
    {
        $organiser = $this->getRecord();

        $organiser->notify(new AccountActivation($organiser));
        User::where('email', config('festival.admin_email'))->first()?->notify(new ApplicationSubmitted($organiser));
    }
}

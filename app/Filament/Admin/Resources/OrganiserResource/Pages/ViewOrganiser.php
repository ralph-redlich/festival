<?php

namespace App\Filament\Admin\Resources\OrganiserResource\Pages;

use App\Filament\Admin\Resources\OrganiserResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrganiser extends ViewRecord
{
    protected static string $resource = OrganiserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            OrganiserResource::resendAction(),
            OrganiserResource::disableAction(),
            OrganiserResource::enableAction(),
        ];
    }
}

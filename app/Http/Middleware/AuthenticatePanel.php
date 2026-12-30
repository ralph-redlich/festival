<?php

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate;

/** Sends signed-out visitors of either panel to the site's own sign-in page. */
class AuthenticatePanel extends Authenticate
{
    protected function redirectTo($request): ?string
    {
        return route('login');
    }
}

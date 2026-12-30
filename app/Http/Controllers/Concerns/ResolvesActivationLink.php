<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Organiser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait ResolvesActivationLink
{
    /** The organiser named by a valid, unused activation link, or null. */
    private function organiserFromLink(Request $request): ?Organiser
    {
        if (! $request->hasValidSignature(absolute: false)) {
            return null;
        }

        // Read from the query string only: that is what was signed. Form fields could say anything.
        $organiser = Organiser::find($request->query('account'));

        if (! $organiser || ! hash_equals(sha1($organiser->email), (string) $request->query('email'))) {
            return null;
        }

        return $organiser->canBeActivated() ? $organiser : null;
    }

    private function deadLink(): RedirectResponse
    {
        return redirect()->route('login')->with('status', 'This activation link is no longer valid. If you have already activated your account, sign in or reset your password. Otherwise, please contact us.');
    }
}

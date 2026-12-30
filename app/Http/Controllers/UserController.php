<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActivationLink;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ResolvesActivationLink;

    public function activate(Request $request)
    {
        $user = $this->organiserFromLink($request);

        if (! $user) {
            return $this->deadLink();
        }

        $existingAccount = User::where('email', $user->email)->exists();
        $action = $user->signedActivationPath('account.register');

        return view('user.registration', compact('user', 'existingAccount', 'action'));
    }
}

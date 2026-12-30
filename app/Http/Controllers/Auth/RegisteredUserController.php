<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\ResolvesActivationLink;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class RegisteredUserController extends Controller
{
    use ResolvesActivationLink;

    /**
     * Activate an organiser's account from the signed link they were emailed.
     *
     * @return RedirectResponse
     *
     * @throws ValidationException
     */
    public function store(Request $request)
    {
        $organiser = $this->organiserFromLink($request);

        if (! $organiser) {
            return $this->deadLink();
        }

        $existingUser = User::where('email', $organiser->email)->first();
        $keepPassword = $existingUser && $request->boolean('keep_password');

        $request->validate([
            'password' => $keepPassword
                ? ['required', 'string']
                : ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        if ($keepPassword && ! Hash::check($request->password, $existingUser->password)) {
            throw ValidationException::withMessages(['password' => 'That is not the current password for this account.']);
        }

        $user = $existingUser ?? new User(['email' => $organiser->email]);
        $user->name = $organiser->name;

        if (! $keepPassword) {
            $user->password = Hash::make($request->password);
            $user->setRememberToken(Str::random(60));
        }

        if (! $user->exists) {
            $user->organiser_id = 0;
        }

        $user->save();

        if (! $user->hasRole('organiser')) {
            $user->assignRole('organiser');
        }

        $organiser->update([
            'user_id' => $user->id,
            'status' => 'activated',
        ]);

        $user->update([
            'organiser_id' => $organiser->id,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(RouteServiceProvider::HOME);
    }

    public function storeAttendee(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $user->assignRole('attendee');

        \Session::flash('created', 'Your account can been created');

        Auth::login($user);

        return redirect()->route('events');
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\Organiser;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class DisabledOrganiser
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response|RedirectResponse)  $next
     * @return Response|RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::user()) {
            $organiser = Organiser::where('user_id', Auth::id())->first();
            if ($organiser?->status === 'disabled') {
                Auth::logout();

                return redirect('/#messages')->with('disabled', 'The account has been disabled');
            }
        }

        return $next($request);
    }
}

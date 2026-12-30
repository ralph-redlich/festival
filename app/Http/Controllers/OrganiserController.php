<?php

namespace App\Http\Controllers;

use App\Models\Organiser;
use App\Models\User;
use App\Notifications\AccountActivation;
use App\Notifications\ApplicationSubmitted;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Honeypot\ProtectAgainstSpam;

/** The public organiser application form. Managing organisers happens in the admin panel. */
class OrganiserController extends Controller
{
    public function __construct()
    {
        $this->middleware(ProtectAgainstSpam::class)->only('store');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Application|RedirectResponse|Redirector
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|max:255',
            'email' => 'required|unique:organisers',
        ], [
            'email.unique' => 'Organiser with this email already exists',
        ]);

        if ($validator->fails()) {
            return redirect('/join-us')
                ->withErrors($validator)
                ->withInput();
        }

        if ($request->input('hear_about') == 'Other') {
            $hear = $request->input('other');
        } else {
            $hear = $request->input('hear_about');
        }

        $slug = rand(1001, 9999).'-'.Str::of($request->input('name'))->slug('-');
        $organiser = Organiser::create([
            'name' => $request->input('name'),
            'slug' => $slug,
            'email' => $request->input('email'),
            'org' => $request->input('org'),
            'phone' => $request->input('phone'),
            'hear_about' => $hear,
            'address1' => $request->input('address1'),
            'street' => $request->input('street'),
            'town' => $request->input('town'),
            'county' => $request->input('county'),
            'eircode' => strtoupper($request->input('eircode')),
            'website' => $request->input('website'),
            'facebook' => $request->input('facebook'),
            'twitter' => $request->input('twitter'),
            'instagram' => $request->input('instagram'),
            'linkedin' => $request->input('linkedin'),
            'events' => $request->input('events'),
            'garda_vetting' => $request->input('garda_vetting'),
            'indemnity_insurance' => $request->input('indemnity_insurance'),
            'public_liability_insurance' => $request->input('public_liability_insurance'),
        ]);

        $organiser->notify(new AccountActivation($organiser));

        User::where('email', config('festival.admin_email'))->first()?->notify(new ApplicationSubmitted($organiser));

        return view('organiser.submitted', compact('organiser'));
    }
}

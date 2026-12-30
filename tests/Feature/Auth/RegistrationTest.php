<?php

namespace Tests\Feature\Auth;

use App\Models\Organiser;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\PanelTestCase;

class RegistrationTest extends PanelTestCase
{
    private const NEW_PASSWORD = ['password' => 'new-password', 'password_confirmation' => 'new-password'];

    private function applicant(array $attributes = []): Organiser
    {
        return Organiser::create([
            'name' => 'Test User', 'slug' => 'test-'.uniqid(), 'email' => 'test@example.com', 'phone' => '1', ...$attributes,
        ]);
    }

    private function submit(Organiser $organiser, array $data)
    {
        return $this->post($organiser->signedActivationPath('account.register'), $data);
    }

    public function test_registration_screen_redirects_to_the_organiser_application(): void
    {
        $this->get('/register')->assertRedirect('/join-us');
    }

    public function test_the_emailed_link_activates_a_new_account(): void
    {
        $organiser = $this->applicant();

        $this->get($organiser->activationUrl())->assertOk()->assertSee('Activate the account');

        $this->submit($organiser, self::NEW_PASSWORD)->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertSame('activated', $organiser->fresh()->status);
        $this->assertTrue(auth()->user()->hasRole('organiser'));
    }

    public function test_knowing_an_email_address_is_not_enough(): void
    {
        $owner = $this->organiser();
        $password = $owner->password;

        foreach ([['keep_password' => 1], self::NEW_PASSWORD] as $data) {
            $this->post('/register', ['name' => 'x', 'email' => $owner->email, ...$data])
                ->assertRedirect(route('login'));
        }

        $this->assertGuest();
        $this->assertSame($password, $owner->fresh()->password);
        $this->get('/activate?account='.$owner->organiser->id)->assertRedirect(route('login'));
    }

    public function test_a_link_cannot_be_pointed_at_another_organiser(): void
    {
        $owner = $this->organiser();
        $mine = $this->applicant();

        // Posted fields are ignored: the account comes from the signed link.
        $this->submit($mine, ['email' => $owner->email, 'account' => $owner->organiser->id, ...self::NEW_PASSWORD]);

        $this->assertSame($mine->email, auth()->user()->email);
        $this->assertTrue(Hash::check('password', $owner->fresh()->password));
    }

    public function test_a_link_stops_working_once_used_or_disabled_or_after_an_email_change(): void
    {
        $owner = $this->organiser();
        $this->submit($owner->organiser, self::NEW_PASSWORD)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('password', $owner->fresh()->password));

        $disabled = $this->applicant(['status' => 'disabled']);
        $this->submit($disabled, self::NEW_PASSWORD)->assertRedirect(route('login'));

        $moved = $this->applicant(['email' => 'typo@example.com']);
        $old = $moved->activationUrl();
        $moved->update(['email' => 'right@example.com']);
        $this->get($old)->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_the_activation_form_renders_both_password_fields_for_an_existing_account(): void
    {
        User::factory()->create(['email' => 'test@example.com']);

        $this->get($this->applicant()->activationUrl())
            ->assertSee('id="password_confirmation" type="password"', false)
            ->assertDontSee('<x-input', false);
    }

    public function test_keeping_an_existing_password_requires_knowing_it(): void
    {
        $user = User::factory()->create(['email' => 'test@example.com']);
        $organiser = $this->applicant();

        $this->submit($organiser, ['keep_password' => 1, 'password' => 'wrong-guess'])->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->assertFalse($user->fresh()->hasRole('organiser'));

        $this->submit($organiser, ['keep_password' => 1, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasRole('organiser'));
    }
}

<?php

namespace Tests\Feature\Auth;

use Tests\Feature\PanelTestCase;

class PanelRedirectTest extends PanelTestCase
{
    public function test_an_organiser_is_not_sent_to_the_admin_panel_after_someone_else_visited_it(): void
    {
        $user = $this->organiser();

        $this->get('/admin')->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(url('/dashboard'));
    }

    public function test_an_organiser_still_returns_to_the_dashboard_page_they_asked_for(): void
    {
        $user = $this->organiser();

        $this->get('/dashboard/events')->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(url('/dashboard/events'));
    }

    public function test_signing_out_of_a_panel_goes_to_the_website(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }
}

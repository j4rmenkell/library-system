<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// After logging out, the Back button must not show the old pages
class BackAfterLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_in_pages_are_never_cached_by_the_browser(): void
    {
        $response = $this->actingAs(User::factory()->librarian()->create())->get('/dashboard');

        $response->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_logging_out_clears_inertias_saved_pages(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect('/')
            ->assertSessionHas('inertia.clear_history', true);

        $this->assertGuest();
    }

    public function test_history_is_encrypted(): void
    {
        $page = $this->actingAs(User::factory()->librarian()->create())
            ->get('/dashboard')
            ->viewData('page');

        $this->assertTrue($page['encryptHistory']);
    }

    public function test_after_logout_the_dashboard_sends_you_to_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'));

        $this->get('/dashboard')->assertRedirect(route('login'));
    }
}

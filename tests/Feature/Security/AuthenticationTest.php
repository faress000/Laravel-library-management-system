<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_credentials_log_in()
    {
        $user = User::factory()->create();
        $this->post('/', ['username' => $user->username, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_are_rejected()
    {
        $user = User::factory()->create();
        $this->post('/', ['username' => $user->username, 'password' => 'wrong'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    /** Session fixation (OWASP A07): the session id must change on login. */
    public function test_session_id_is_regenerated_on_login()
    {
        $user = User::factory()->create();
        $fixedId = str_repeat('a', 40);

        $response = $this->withCookie(config('session.cookie'), $fixedId)
            ->post('/', ['username' => $user->username, 'password' => 'password']);

        $cookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);
        $newId = CookieValuePrefix::remove(decrypt($cookie->getValue(), false));
        $this->assertNotSame($fixedId, $newId, 'Session id was not regenerated after login');
    }

    /** Brute force (OWASP A07): login must be throttled. */
    public function test_login_is_throttled_after_five_failed_attempts()
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/', ['username' => $user->username, 'password' => 'wrong-' . $i]);
        }

        // 6th attempt with the CORRECT password must still be blocked.
        $this->post('/', ['username' => $user->username, 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_new_password_must_be_at_least_8_characters()
    {
        $this->librarian();
        $this->post('/change-password', [
            'c_password' => 'password',
            'password' => '123',
            'password_confirmation' => '123',
        ])->assertSessionHasErrors('password');
    }
}

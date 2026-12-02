<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionAuthTest extends TestCase
{
    use RefreshDatabase;

    private const USER_EMAIL = 'jane@example.com';

    private const USER_NAME = 'Jane Doe';

    private const LOGIN_URI = '/api/login';

    private const LOGOUT_URI = '/api/logout';

    private const REGISTER_URI = '/api/register';

    /**
     * @return array<string, string>
     */
    private function statefulHeaders(): array
    {
        return [
            'Origin' => 'http://localhost',
            'Referer' => 'http://localhost',
        ];
    }

    public function test_user_can_register_with_session(): void
    {
        $response = $this->withHeaders($this->statefulHeaders())
            ->postJson(self::REGISTER_URI, [
                'name' => self::USER_NAME,
                'email' => self::USER_EMAIL,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

        $response->assertCreated()
            ->assertJsonPath('user.name', self::USER_NAME)
            ->assertJsonPath('user.email', self::USER_EMAIL)
            ->assertJsonMissingPath('token');

        $this->assertAuthenticated('web');
        $this->assertModelExists(User::query()->where('email', self::USER_EMAIL)->first());
    }

    public function test_register_requires_valid_payload(): void
    {
        $this->withHeaders($this->statefulHeaders())
            ->postJson(self::REGISTER_URI, [
                'name' => '',
                'email' => 'not-an-email',
                'password' => 'short',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertGuest('web');
    }

    public function test_user_can_login_with_session(): void
    {
        $user = User::factory()->create([
            'email' => self::USER_EMAIL,
            'password' => 'password',
        ]);

        $this->withHeaders($this->statefulHeaders())
            ->postJson(self::LOGIN_URI, [
                'email' => self::USER_EMAIL,
                'password' => 'password',
            ])
            ->assertOk()
            ->assertJsonPath('message', __('auth.login_success'))
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', self::USER_EMAIL)
            ->assertJsonMissingPath('token');

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => self::USER_EMAIL,
            'password' => 'password',
        ]);

        $this->withHeaders($this->statefulHeaders())
            ->postJson(self::LOGIN_URI, [
                'email' => self::USER_EMAIL,
                'password' => 'wrong-password',
            ])
            ->assertUnauthorized()
            ->assertExactJson(['message' => __('auth.failed')]);

        $this->assertGuest('web');
    }

    public function test_login_requires_existing_email(): void
    {
        $this->withHeaders($this->statefulHeaders())
            ->postJson(self::LOGIN_URI, [
                'email' => 'missing@example.com',
                'password' => 'password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertGuest('web');
    }

    public function test_authenticated_user_can_logout_session(): void
    {
        $user = User::factory()->create([
            'email' => self::USER_EMAIL,
            'password' => 'password',
        ]);

        $this->withHeaders($this->statefulHeaders())
            ->postJson(self::LOGIN_URI, [
                'email' => self::USER_EMAIL,
                'password' => 'password',
            ])
            ->assertOk();

        $this->assertAuthenticatedAs($user, 'web');

        $this->withHeaders($this->statefulHeaders())
            ->postJson(self::LOGOUT_URI)
            ->assertNoContent();

        $this->assertGuest('web');
    }

    public function test_guest_cannot_logout_session(): void
    {
        $this->withHeaders($this->statefulHeaders())
            ->postJson(self::LOGOUT_URI)
            ->assertUnauthorized()
            ->assertExactJson(['message' => __('auth.unauthenticated')]);
    }
}

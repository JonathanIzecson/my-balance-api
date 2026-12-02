<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class TokenAuthTest extends TestCase
{
    use RefreshDatabase;

    private const USER_EMAIL = 'jane@example.com';

    private const USER_NAME = 'Jane Doe';

    private const LOGIN_URI = '/api/token/auth/login';

    private const LOGOUT_URI = '/api/token/auth/logout';

    private const REGISTER_URI = '/api/token/auth/register';

    public function test_user_can_register_with_token(): void
    {
        $response = $this->postJson(self::REGISTER_URI, [
            'name' => self::USER_NAME,
            'email' => self::USER_EMAIL,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', __('auth.register_success'))
            ->assertJsonPath('user.name', self::USER_NAME)
            ->assertJsonPath('user.email', self::USER_EMAIL)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['token']);

        $user = User::query()->where('email', self::USER_EMAIL)->first();

        $this->assertModelExists($user);
        $this->assertNotEmpty($response->json('token'));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_register_requires_valid_payload(): void
    {
        $this->postJson(self::REGISTER_URI, [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => self::USER_EMAIL]);

        $this->postJson(self::REGISTER_URI, [
            'name' => self::USER_NAME,
            'email' => self::USER_EMAIL,
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_login_with_token(): void
    {
        $user = User::factory()->create([
            'email' => self::USER_EMAIL,
            'password' => 'password',
        ]);

        $response = $this->postJson(self::LOGIN_URI, [
            'email' => self::USER_EMAIL,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', __('auth.login_success'))
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', self::USER_EMAIL)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['token']);

        $this->assertSame(1, $user->fresh()->tokens()->count());
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => self::USER_EMAIL,
            'password' => 'password',
        ]);

        $this->postJson(self::LOGIN_URI, [
            'email' => self::USER_EMAIL,
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertExactJson(['message' => __('auth.failed')]);
    }

    public function test_login_requires_existing_email(): void
    {
        $this->postJson(self::LOGIN_URI, [
            'email' => 'missing@example.com',
            'password' => 'password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_authenticated_user_can_logout_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken(self::USER_EMAIL);

        $this->withToken($token->plainTextToken)
            ->postJson(self::LOGOUT_URI)
            ->assertOk()
            ->assertExactJson(['message' => __('auth.logout_success')]);

        $this->assertNull(PersonalAccessToken::find($token->accessToken->id));
    }

    public function test_guest_cannot_logout_token(): void
    {
        $this->postJson(self::LOGOUT_URI)
            ->assertUnauthorized()
            ->assertExactJson(['message' => __('auth.unauthenticated')]);
    }

    public function test_token_can_access_protected_route(): void
    {
        $user = User::factory()->create([
            'email' => self::USER_EMAIL,
            'password' => 'password',
        ]);

        $token = $this->postJson(self::LOGIN_URI, [
            'email' => self::USER_EMAIL,
            'password' => 'password',
        ])->json('token');

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', self::USER_EMAIL);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'display_name' => 'Mobile User',
            'email' => 'mobile@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
            'device_name' => 'flutter-test',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.user.display_name', 'Mobile User')
            ->assertJsonPath('data.user.role', 'user')
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'email', 'display_name', 'role'],
                    'token',
                    'token_type',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'mobile@example.com',
            'display_name' => 'Mobile User',
            'role' => 'user',
        ]);

        $this->assertTrue(Str::isUuid($response->json('data.user.id')));
    }

    public function test_user_can_login_with_email_and_password(): void
    {
        User::factory()->create([
            'email' => 'mobile@example.com',
            'password' => 'password123',
            'display_name' => 'Mobile User',
            'role' => 'owner',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'mobile@example.com',
            'password' => 'password123',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.user.display_name', 'Mobile User')
            ->assertJsonPath('data.user.role', 'owner')
            ->assertJsonPath('data.token_type', 'Bearer');
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'mobile@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'mobile@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable();
    }

    public function test_authenticated_user_can_be_returned(): void
    {
        $user = User::factory()->create([
            'display_name' => 'Mobile User',
            'role' => 'merchant',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.display_name', 'Mobile User')
            ->assertJsonPath('data.user.role', 'merchant');
    }

    public function test_user_can_logout_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('flutter-test');

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);

        $this->withToken($token->plainTextToken)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout successful.');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);
    }
}

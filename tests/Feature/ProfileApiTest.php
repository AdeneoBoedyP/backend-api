<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_read_profile(): void
    {
        $user = User::factory()->create([
            'display_name' => 'Mobile User',
            'phone' => '08123456789',
            'role' => 'user',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Profil berhasil dimuat')
            ->assertJsonPath('data.display_name', 'Mobile User')
            ->assertJsonPath('data.phone', '08123456789')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'email',
                    'display_name',
                    'phone',
                    'address',
                    'latitude',
                    'longitude',
                    'photo_url',
                    'kos_name',
                    'kos_access_code',
                    'room_number',
                    'room_type',
                    'active_until',
                    'active_rent_history',
                ],
            ]);
    }

    public function test_authenticated_user_can_update_profile(): void
    {
        $user = User::factory()->create([
            'display_name' => 'Old Name',
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/profile', [
            'display_name' => 'New Name',
            'phone' => '08123456789',
            'address' => 'Jl. Contoh',
            'latitude' => -6.2,
            'longitude' => 106.816666,
            'photo_url' => 'data:image/jpeg;base64,abc123',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.display_name', 'New Name')
            ->assertJsonPath('data.photo_url', 'data:image/jpeg;base64,abc123');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'display_name' => 'New Name',
            'phone' => '08123456789',
        ]);
    }

    public function test_authenticated_user_can_change_password(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/profile/change-password', [
            'current_password' => 'old-password',
            'new_password' => 'new-password',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Kata sandi berhasil diubah');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/profile/change-password', [
            'current_password' => 'wrong-password',
            'new_password' => 'new-password',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Kata sandi saat ini tidak sesuai');
    }
}

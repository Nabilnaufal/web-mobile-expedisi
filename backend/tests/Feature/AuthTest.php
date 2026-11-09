<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_berhasil_dengan_kredensial_valid(): void
    {
        $user = User::factory()->create([
            'email' => 'driver@antarbarang.com',
            'password' => bcrypt('password123'),
            'role' => UserRole::DRIVER,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'driver@antarbarang.com',
            'password' => 'password123',
            'device_name' => 'Android Driver App',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Login berhasil',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'token_type',
                    'user' => ['id', 'name', 'email', 'role'],
                ],
            ]);

        $this->assertEquals('Bearer', $response->json('data.token_type'));
        $this->assertEquals('driver', $response->json('data.user.role'));
    }

    public function test_login_gagal_dengan_kredensial_salah(): void
    {
        User::factory()->create([
            'email' => 'driver@antarbarang.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'driver@antarbarang.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'code' => 'INVALID_CREDENTIALS',
            ]);
    }

    public function test_user_nonaktif_ditolak_saat_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@antarbarang.com',
            'password' => bcrypt('password123'),
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@antarbarang.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'code' => 'ACCOUNT_INACTIVE',
            ]);
    }

    public function test_api_token_dapat_dimuat_dan_dicabut(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::SUPPLIER,
            'is_active' => true,
        ]);

        $token1 = $user->createToken('Device 1')->plainTextToken;
        $tokenId = $user->tokens()->first()->id;

        $responseList = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->getJson('/api/v1/auth/tokens');

        $responseList->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => ['id', 'name', 'created_at'],
                ],
            ]);

        $responseDelete = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->deleteJson("/api/v1/auth/tokens/{$tokenId}");

        $responseDelete->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Token berhasil dicabut',
            ]);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenId,
        ]);
    }

    public function test_supplier_dapat_memperbarui_identitas_dan_passwordnya_sendiri(): void
    {
        $user = User::factory()->create([
            'name' => 'Supplier Lama',
            'email' => 'supplier-lama@antarbarang.com',
            'password' => bcrypt('password-lama'),
            'role' => UserRole::SUPPLIER,
            'is_active' => true,
        ]);

        $token = $user->createToken('Supplier Web')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/v1/supplier/profile', [
                'name' => 'Supplier Baru',
                'email' => 'supplier-baru@antarbarang.com',
                'phone' => '081234567890',
                'current_password' => 'password-lama',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.user.name', 'Supplier Baru')
            ->assertJsonPath('data.user.email', 'supplier-baru@antarbarang.com');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Supplier Baru',
            'email' => 'supplier-baru@antarbarang.com',
            'phone' => '081234567890',
        ]);
        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));
    }
}

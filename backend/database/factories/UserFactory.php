<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => UserRole::CUSTOMER,
            'phone' => fake()->phoneNumber(),
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function role(UserRole|string $role): static
    {
        return $this->state(fn () => [
            'role' => $role instanceof UserRole ? $role : UserRole::from($role),
        ]);
    }

    public function supplier(): static
    {
        return $this->role(UserRole::SUPPLIER);
    }

    public function customer(): static
    {
        return $this->role(UserRole::CUSTOMER);
    }

    public function kepalaGudang(): static
    {
        return $this->role(UserRole::KEPALA_GUDANG);
    }

    public function warehouseStaff(): static
    {
        return $this->role(UserRole::WAREHOUSE_STAFF);
    }

    public function driver(): static
    {
        return $this->role(UserRole::DRIVER);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }
}

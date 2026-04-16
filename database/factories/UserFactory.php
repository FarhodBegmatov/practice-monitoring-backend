<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Organization;
use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(), // Avtomatik yangi tashkilot yaratadi
            'group_id' => null, // Student bo'lsa keyinchalik state orqali biriktiramiz
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => fake()->randomElement(['student', 'supervisor', 'admin', 'officer', 'auditor']),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Faqat talaba yaratish uchun maxsus holat (State)
     */
    public function student(): static
    {
        return $this->state(fn(array $attributes) => [
            'role' => 'student',
            'group_id' => Group::factory(), // Talaba bo'lsa guruh ham yaratiladi
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn(array $attributes) => [
            'role' => 'admin',
        ]);
    }

    public function superadmin(): static
    {
        return $this->state(fn(array $attributes) => [
            'role' => 'superadmin',
            'organization_id' => null,
        ]);
    }

    public function auditor(): static
    {
        return $this->state(fn(array $attributes) => [
            'role' => 'auditor',
        ]);
    }

    public function supervisor(): static
    {
        return $this->state(fn(array $attributes) => [
            'role' => 'supervisor',
        ]);
    }

    public function officer(): static
    {
        return $this->state(fn(array $attributes) => [
            'role' => 'officer',
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn(array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
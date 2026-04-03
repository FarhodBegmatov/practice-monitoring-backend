<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroupFactory extends Factory
{
    protected $model = Group::class;

    public function definition(): array
    {
        return [
            // Har bir guruh yaratilganda avtomatik yangi tashkilot yaratadi
            'organization_id' => Organization::factory(),

            // Guruh rahbari sifatida yangi foydalanuvchi yaratadi (role: supervisor)
            'supervisor_id' => User::factory()->state(['role' => 'supervisor']),

            'name' => 'Group ' . fake()->word(),
            'lat' => 41.3111,
            'lng' => 69.2797,
            'radius' => 500,
        ];
    }
}
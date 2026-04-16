<?php

namespace Database\Factories;

use App\Models\Faculty;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

class FacultyFactory extends Factory
{
    protected $model = Faculty::class;

    public function definition(): array
    {
        $faculties = [
            'Kompyuter injiniringi', 
            'Dasturiy injiniring', 
            'Kiberxavfsizlik', 
            'Iqtisodiyot', 
            'Menejment', 
            'Logistika', 
            'Axborot xavfsizligi', 
            'Telekommunikatsiya texnologiyalari',
            'Sun\'iy intellekt',
            'Elektronika va avtomatika'
        ];

        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->randomElement($faculties) . ' Fakulteti',
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Database\Eloquent\Factories\Factory;

class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        $departments = [
            'Dasturiy mahsulotlarni ishlab chiqish', 
            'Axborot tizimlari', 
            'Matematik modellashtirish', 
            'Tizimli tahlil', 
            'Ma\'lumotlar ilmi (Data Science)', 
            'Sun\'iy intellekt',
            'Iqtisodiy tahlil', 
            'Buxgalteriya hisobi va audit',
            'Kiberxavfsizlik texnologiyalari',
            'Telekommunikatsiya tarmoqlari'
        ];

        return [
            'faculty_id' => Faculty::factory(),
            'name' => fake()->randomElement($departments) . ' Kafedrasi',
        ];
    }
}

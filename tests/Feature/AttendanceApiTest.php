<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Group;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AttendanceApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Talaba radius ichida bo'lsa, muvaffaqiyatli check-in qilishi kerak
     */
    public function test_student_can_check_in_successfully()
    {
        // 1. Ma'lumotlarni yaratish (Sizda bu qism tayyor)
        $org = Organization::factory()->create();
        $supervisor = User::factory()->create(['organization_id' => $org->id, 'role' => 'supervisor']);
        $group = Group::factory()->create([
            'organization_id' => $org->id,
            'supervisor_id' => $supervisor->id,
            'lat' => 41.3111,
            'lng' => 69.2797,
            'radius' => 500
        ]);
        $student = User::factory()->create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'role' => 'student'
        ]);

        // 2. API'ga so'rov yuborish
        $response = $this->actingAs($student, 'sanctum')
            ->postJson('/api/v1/mobile/attendance/check-in', [ // 'mobile' qo'shildi
                'lat' => 41.3111,
                'lng' => 69.2797
            ]);

        // 3. TEKSHIRUVLAR (Assertions) - MANA SHU QISMNI QO'SHING:

        // a) Status kodi 201 (Created) ekanligini tekshirish
        $response->assertStatus(201);

        // b) Qaytgan JSON tarkibini tekshirish
        $response->assertJson([
            'status' => true,
        ]);

        // d) Ma'lumotlar bazasida yangi davomat yozuvi yaratilganini tekshirish
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'status' => 'present',
        ]);
    }
}
<?php

namespace Tests\Unit;

use Tests\TestCase; // Laravel TestCase bo'lishi shart!
use App\Models\User;
use App\Models\Group;
use App\Models\Organization;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AttendanceServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AttendanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AttendanceService::class);
    }

    /** @test */
    public function test_it_throws_exception_when_student_is_outside_of_group_radius()
    {
        $org = Organization::factory()->create();
        $group = Group::factory()->create([
            'organization_id' => $org->id,
            'lat' => 41.3111,
            'lng' => 69.2797,
            'radius' => 100
        ]);

        $student = User::factory()->create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'role' => 'student'
        ]);

        // Talaba uzoqda (Samarqand koordinatasi)
        $outsideCoords = ['lat' => 39.6270, 'lng' => 66.9750];

        $this->expectException(\Exception::class);

        $this->service->checkIn($outsideCoords, $student->id);
    }

    /** @test */
    public function test_it_saves_attendance_correctly_when_inside_radius()
    {
        $org = Organization::factory()->create();
        $group = Group::factory()->create([
            'organization_id' => $org->id,
            'lat' => 41.3111,
            'lng' => 69.2797,
            'radius' => 500
        ]);

        $student = User::factory()->create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'role' => 'student'
        ]);

        // Talaba markazda
        $insideCoords = ['lat' => 41.3111, 'lng' => 69.2797];

        $attendance = $this->service->checkIn($insideCoords, $student->id);

        $this->assertNotNull($attendance);
        $this->assertEquals('present', $attendance->status);
        $this->assertDatabaseHas('attendances', ['student_id' => $student->id]);
    }
}
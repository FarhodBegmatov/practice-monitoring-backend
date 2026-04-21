<?php
namespace App\Http\Controllers\Api\V1;
require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$student = \App\Models\User::factory()->create(['role' => 'student', 'group_id' => 1]);
\App\Models\Attendance::create([
    'student_id' => $student->id,
    'group_id' => 1,
    'supervisor_id' => 1,
    'date' => '2026-04-21',
    'status' => 'present',
    'check_in' => '09:15:00',
    'check_out' => '17:00:00'
]);

$controller = app()->make(\App\Http\Controllers\Api\V1\DailyBoardController::class);
$request = \Illuminate\Http\Request::create('/api/v1/attendance/daily/1/export', 'GET', [
    'type' => 'daily',
    'date' => '2026-04-21',
    'token' => \App\Models\User::first()->createToken('test')->plainTextToken
]);
$response = $controller->export($request, 1);
echo "STATUS: " . $response->getStatusCode() . "\n";
echo substr($response->getContent(), 0, 500);

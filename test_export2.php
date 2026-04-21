<?php
namespace App\Http\Controllers\Api\V1;
require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$controller = app()->make(\App\Http\Controllers\Api\V1\DailyBoardController::class);
$request = \Illuminate\Http\Request::create('/api/v1/attendance/daily/1/export', 'GET', [
    'type' => 'daily',
    'date' => '2026-04-21',
    'token' => \App\Models\User::first()->createToken('test')->plainTextToken
]);
$response = $controller->export($request, 1);
echo "STATUS: " . $response->getStatusCode() . "\n";
echo substr($response->getContent(), 0, 500);

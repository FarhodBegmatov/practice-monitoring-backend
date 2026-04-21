<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$request = Illuminate\Http\Request::create('/api/v1/attendance/daily/1/export', 'GET', [
    'type' => 'overall',
    'date' => '2026-04-21',
    'token' => '1|test' 
]);

// Since token authentication is manual, we need a real token or we disable it for the test
// Let's create an admin token
$user = \App\Models\User::first();
$token = $user->createToken('test-token')->plainTextToken;

$request = Illuminate\Http\Request::create('/api/v1/attendance/daily/1/export', 'GET', [
    'type' => 'overall',
    'date' => '2026-04-21',
    'token' => $token 
]);

$response = $kernel->handle($request);

echo "Status Code: " . $response->getStatusCode() . "\n";
echo "Headers: \n";
print_r($response->headers->all());
echo "Content: \n";
echo substr($response->getContent(), 0, 500);

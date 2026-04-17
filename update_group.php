<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$group = \App\Models\Group::find(1);
if ($group) {
    $group->department_id = 64;
    $group->save();
    echo "Group updated successfully.\n";
} else {
    echo "Group not found.\n";
}

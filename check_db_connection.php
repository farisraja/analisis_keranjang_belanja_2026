<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

$kernel->bootstrap();

try {
    $dbName = DB::connection()->getDatabaseName();
    echo "Connected successfully to database: " . $dbName . "\n";
    
    // Check if users table exists
    $count = DB::table('users')->count();
    echo "Users count: " . $count . "\n";
    
    // Check if username column exists
    $columns = \Illuminate\Support\Facades\Schema::getColumnListing('users');
    if (in_array('username', $columns)) {
        echo "Column 'username' EXISTS in 'users' table.\n";
    } else {
        echo "Column 'username' DOES NOT EXIST in 'users' table.\n";
    }

    // Dump the users
    $users = DB::table('users')->get();
    echo "\nUser Data:\n";
    foreach ($users as $user) {
        echo "ID: " . $user->id . " | Name: " . $user->name . " | Username: " . ($user->username ?? 'NULL') . " | Email: " . $user->email . "\n";
    }

} catch (\Exception $e) {
    echo "Database Error: " . $e->getMessage() . "\n";
}

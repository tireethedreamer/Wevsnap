<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

// Disposable local test database; never migrate:fresh against the application DB.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('local') || config('database.default') !== 'mysql' || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)) {
    fwrite(STDERR, "Requires a local MySQL development connection.\n");
    exit(1);
}
$database = 'wevsnap_team_test_'.bin2hex(random_bytes(8));
$connection = DB::connection();
$connection->statement('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$exitCode = 1;
try {
    $process = new Process([
        PHP_BINARY, 'vendor/phpunit/phpunit/phpunit', '--filter=TeamBackendTest|BookingSubmitTest|BookingApprovalCodeTest|KodeBookingGeneratorTest', '--no-progress',
    ], base_path(), [
        'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => $database, 'DB_URL' => '',
        'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
    ], null, 180);
    $exitCode = $process->run(fn ($type, $buffer) => print ($buffer));
} finally {
    if (preg_match('/^wevsnap_team_test_[a-f0-9]{16}$/', $database)) {
        $connection->statement('DROP DATABASE `'.$database.'`');
        echo "Disposable MySQL test database removed.\n";
    }
}
exit($exitCode);

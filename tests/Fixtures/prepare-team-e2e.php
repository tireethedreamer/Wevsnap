<?php

use App\Models\PaketLayanan;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$expected = storage_path('app/team-e2e/database.sqlite');
if (! app()->environment('testing') || config('database.default') !== 'sqlite' || realpath($expected) === false || realpath(config('database.connections.sqlite.database')) !== realpath($expected)) {
    throw new RuntimeException('E2E fixture must use its dedicated SQLite file.');
}
Artisan::call('migrate:fresh', ['--force' => true]);
$users = [];
foreach (['owner', 'admin', 'editor'] as $role) {
    $password = Str::random(24);
    $user = User::create(['name' => '[SIMULASI] '.ucfirst($role), 'email' => $role.'@example.test', 'password' => $password, 'role' => $role, 'aktif' => true]);
    $users[$role] = ['id' => $user->id, 'email' => $user->email, 'password' => $password];
}
$paket = PaketLayanan::create(['nama_paket' => 'Emerald Moment', 'deskripsi' => '[DEMO] E2E terisolasi', 'harga' => 0, 'durasi_jam' => 0, 'aktif' => true]);
echo json_encode(['users' => $users, 'packageId' => $paket->id, 'date' => now('Asia/Jakarta')->addDays(20)->toDateString(), 'deadline' => now('Asia/Jakarta')->addDays(25)->format('Y-m-d\TH:i')]);

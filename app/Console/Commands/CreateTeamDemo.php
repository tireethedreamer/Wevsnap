<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CreateTeamDemo extends Command
{
    protected $signature = 'wevsnap:demo-team';

    protected $description = 'Buat tiga akun simulasi lokal dengan kata sandi acak (tanpa menimpa akun yang ada)';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Akun demo hanya boleh dibuat di lingkungan local/testing.');

            return self::FAILURE;
        }
        $path = storage_path('app/private/team-demo-credentials.txt');
        File::ensureDirectoryExists(dirname($path));
        $lines = [];
        foreach (['owner', 'admin', 'editor'] as $role) {
            $email = $role.'.demo@example.test';
            if (User::where('email', $email)->exists()) {
                $this->line('Akun '.$email.' sudah ada; tidak diubah.');

                continue;
            }
            $password = Str::random(24);
            User::create(['name' => '[DEMO] '.ucfirst($role), 'email' => $email, 'password' => $password, 'role' => $role, 'aktif' => true]);
            $lines[] = $email.' | '.$password;
        }
        if ($lines) {
            File::append($path, "AKUN SIMULASI LOKAL — jangan commit atau gunakan di produksi\n".implode("\n", $lines)."\n");
            if (PHP_OS_FAMILY !== 'Windows') {
                chmod($path, 0600);
            }
        }
        $this->info('Kredensial demo lokal: '.$path);

        return self::SUCCESS;
    }
}

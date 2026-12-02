<?php

// Read-only metadata probe. Never run migrations, seeds, or session HTTP writes.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$result = ['driver' => config('database.default'), 'connected' => false,
    'whatsapp_config_loaded' => config('wevsnap') !== null, 'session_driver' => config('session.driver')];
try {
    Illuminate\Support\Facades\DB::select('SELECT 1 AS connection_probe');
    $result['connected'] = true;
    $schema = Illuminate\Support\Facades\DB::connection()->getSchemaBuilder();
    foreach (['users', 'sessions', 'paket_layanan', 'klien', 'booking', 'jadwal', 'proyek', 'penugasan', 'checklist_pekerjaan', 'progres_pekerjaan', 'hasil_pekerjaan'] as $table) {
        $result['tables'][$table] = $schema->hasTable($table) ? $schema->getColumnListing($table) : null;
    }
} catch (Throwable $error) {
    // Do not expose host, database name, user, credentials or client records.
    $result['error_type'] = get_class($error);
    $result['error_code'] = $error instanceof PDOException || $error instanceof Illuminate\Database\QueryException ? (string) $error->getCode() : null;
}
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;

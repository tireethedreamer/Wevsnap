<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;

// Test-only rendering: transient in-memory user, no accounts, DB queries or sessions persisted.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['session.driver' => 'array', 'cache.default' => 'array', 'app.url' => 'http://127.0.0.1:4180']);
URL::forceRootUrl('http://127.0.0.1:4180');
$request = Request::create('http://127.0.0.1:4180/');
$request->setLaravelSession(app('session')->driver());
$app->instance('request', $request);
app('router')->post('/fixture-login', fn () => abort(501))->name('fixture.team.login');
app('router')->get('/fixture-dashboard', fn () => abort(501))->name('fixture.team.dashboard');
app('router')->getRoutes()->refreshNameLookups();
$output = storage_path('app/team-ui');
File::ensureDirectoryExists($output);
$notice = '<p style="margin:0;padding:8px;text-align:center;background:#eee;font:12px sans-serif;grid-column:1/-1">SIMULASI UI — bukan akun, booking, statistik, atau proyek operasional.</p>';
$render = function (string $name, string $view, array $data = []) use ($output, $notice) {
    $html = view($view, $data + ['authContract' => [], 'teamRoutes' => [], 'operationRoutes' => [], 'workRoutes' => []])->render();
    file_put_contents($output.'/'.$name.'.html', preg_replace('/(<body[^>]*>)/', '$1'.$notice, $html, 1));
};
$render('login', 'tim.login');
$render('login-connected', 'tim.login', ['authContract' => ['identifier' => 'email', 'login_route' => 'fixture.team.login', 'success_route' => 'fixture.team.dashboard']]);
$render('guest', 'tim.dashboard.owner', ['proyek' => [['nama_proyek' => 'PRIVATE-UI-RECORD']]]);
$projects = [
    ['nama_proyek' => 'Proyek simulasi A', 'status_proyek' => 'belum_dimulai', 'ringkasan' => 'Data pengujian UI · Diamond Moment', 'deadline' => '20 Desember 2026'],
    ['nama_proyek' => 'Proyek simulasi B', 'status_proyek' => 'berjalan', 'ringkasan' => 'Data pengujian UI · Sapphire Moment', 'deadline' => '21 Desember 2026'],
    ['nama_proyek' => 'Proyek simulasi C', 'status_proyek' => 'selesai', 'ringkasan' => 'Data pengujian UI · Emerald Moment'],
];
$metricValues = [
    'owner' => ['proyek_aktif' => 2, 'booking_baru' => 1, 'perlu_keputusan' => 1, 'proyek_selesai' => 1],
    'admin' => ['permintaan_baru' => 3, 'booking_aktif' => 2, 'dp_perlu_ditinjau' => 1, 'nilai_paket' => '1120000.00'],
    'editor' => ['tugas_aktif' => 1, 'hari_h_terdekat' => 1, 'menunggu_revisi' => 0, 'perlu_upload' => 1],
];
foreach (['owner', 'admin', 'editor'] as $role) {
    auth()->setUser((new User)->forceFill(['id' => 991, 'name' => ucfirst($role).' simulasi UI', 'role' => $role]));
    $render($role.'-empty', 'tim.dashboard.'.$role);
    $proyek = $role === 'editor' ? [$projects[1] + ['persentase_progres' => 70]] : $projects;
    if ($role === 'admin') {
        foreach ($proyek as $i => &$item) {
            $item['persentase_progres'] = [20, 70, 100][$i];
        }
        unset($item);
    }
    $render($role, 'tim.dashboard.'.$role, [
        'stats' => $metricValues[$role], 'proyek' => $proyek,
        'fokus' => [['judul' => 'Catatan simulasi UI', 'keterangan' => 'Koordinasi dan periksa pekerjaan tim (simulasi).', 'tanggal' => '20 Desember 2026']],
        'tugas' => [['nama_tugas' => 'Tugas simulasi produksi', 'deadline' => '21 Desember 2026', 'status_pekerjaan' => 'dikerjakan']],
        'jadwal' => [['tanggal_final' => now('Asia/Jakarta')->toDateString(), 'judul' => 'Jadwal simulasi UI']],
    ]);
}
$render('wrong-role', 'tim.dashboard.owner', ['proyek' => [['nama_proyek' => 'PRIVATE-UI-RECORD']]]);
echo "Team UI fixtures rendered without database: $output\n";

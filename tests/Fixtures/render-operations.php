<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;

// Isolated fixtures only. No database, persistent accounts, real decisions or routes in application code.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['session.driver' => 'array', 'cache.default' => 'array', 'app.url' => 'http://127.0.0.1:4182']);
URL::forceRootUrl('http://127.0.0.1:4182');
$request = Request::create('http://127.0.0.1:4182/');
$request->setLaravelSession(app('session')->driver());
$app->instance('request', $request);
foreach (['dashboard' => '/dashboard', 'inbox' => '/bookings', 'calendar' => '/calendar', 'monitoring' => '/projects', 'booking-show' => '/bookings/{booking}', 'project-show' => '/projects/{project}'] as $key => $uri) {
    app('router')->get($uri, fn () => abort(501))->name('fixture.ops.'.$key);
}
foreach (['accept', 'reject'] as $action) {
    app('router')->post('/bookings/{booking}/'.$action, fn () => abort(501))->name('fixture.ops.'.$action);
}
app('router')->getRoutes()->refreshNameLookups();
auth()->setUser((new User)->forceFill(['id' => 992, 'name' => 'Admin simulasi UI', 'role' => 'admin']));
$teamRoutes = ['dashboard' => 'fixture.ops.dashboard', 'inbox' => 'fixture.ops.inbox', 'monitoring' => 'fixture.ops.monitoring', 'calendar' => 'fixture.ops.calendar'];
$operationRoutes = ['booking-show' => 'fixture.ops.booking-show', 'project-show' => 'fixture.ops.project-show'];
$base = compact('teamRoutes', 'operationRoutes') + ['authContract' => []];
$today = now('Asia/Jakarta');
$bookings = [
    ['id' => 101, 'nama_pelanggan' => 'Calon pelanggan simulasi A', 'status_booking' => 'menunggu_konfirmasi', 'jenis_acara' => 'Acara simulasi', 'tanggal_pengajuan' => $today->copy()->subDays(2)->toDateString(), 'tanggal_diminta' => $today->copy()->addDays(5)->toDateString(), 'paket' => 'Sapphire (simulasi)', 'bentrok' => true, 'keterangan_bentrok' => 'Penugasan kru bertabrakan menurut fixture UI.', 'detail_params' => ['booking' => 101]],
    ['id' => 102, 'nama_pelanggan' => 'Calon pelanggan simulasi B', 'status_booking' => 'menunggu_konfirmasi', 'jenis_acara' => 'Acara simulasi', 'tanggal_pengajuan' => $today->copy()->subDay()->toDateString(), 'tanggal_diminta' => $today->copy()->addDays(6)->toDateString(), 'paket' => 'Diamond (simulasi)', 'bentrok' => false, 'detail_params' => ['booking' => 102]],
    ['id' => 103, 'nama_pelanggan' => 'Calon pelanggan simulasi C', 'status_booking' => 'menunggu_konfirmasi', 'tanggal_pengajuan' => $today->toDateString(), 'tanggal_diminta' => $today->copy()->addDays(7)->toDateString(), 'detail_params' => ['booking' => 103]],
];
$proyek = [
    ['id' => 201, 'nama_proyek' => 'Proyek simulasi tenggat berikutnya', 'status_proyek' => 'belum_dimulai', 'tahap' => 'menunggu_dp', 'persentase_progres' => 20, 'deadline' => $today->copy()->addDays(7)->toDateString(), 'paket' => 'Diamond (simulasi)', 'kru' => 'Kru simulasi A', 'detail_params' => ['project' => 201]],
    ['id' => 202, 'nama_proyek' => 'Proyek simulasi tenggat dekat', 'status_proyek' => 'berjalan', 'tahap' => 'editing', 'persentase_progres' => 70, 'deadline' => $today->copy()->addDay()->toDateString(), 'paket' => 'Sapphire (simulasi)', 'kru' => 'Kru simulasi B', 'detail_params' => ['project' => 202], 'brief' => 'Brief pengujian UI terisolasi.'],
    ['id' => 203, 'nama_proyek' => 'Proyek simulasi tanpa deadline', 'status_proyek' => 'belum_dimulai', 'detail_params' => ['project' => 203]],
    ['id' => 204, 'nama_proyek' => 'Proyek simulasi selesai', 'status_proyek' => 'selesai', 'tahap' => 'selesai', 'persentase_progres' => 100, 'deadline' => $today->copy()->addDays(9)->toDateString(), 'detail_params' => ['project' => 204]],
];
$month = $today->format('Y-m-');
$jadwal = [
    ['tanggal_final' => $month.'03', 'judul' => 'Booking Editing simulasi', 'tahap' => 'editing', 'keterangan' => 'Informasi fixture.', 'riwayat' => [['catatan' => 'Catatan jadwal simulasi', 'waktu_pembaruan' => $month.'01 10:00']]],
    ['tanggal_final' => $month.'05', 'judul' => 'Booking DP simulasi', 'tahap' => 'menunggu_dp', 'bentrok' => true],
    ['tanggal_final' => $month.'08', 'judul' => 'Booking selesai simulasi', 'tahap' => 'selesai', 'bentrok' => false],
];
$output = storage_path('app/operations-ui');
File::ensureDirectoryExists($output);
$notice = '<p style="margin:0;padding:8px;text-align:center;background:#eee;font:12px sans-serif;grid-column:1/-1">SIMULASI UI — bukan data booking, proyek, atau keputusan operasional.</p>';
$render = function (string $file, string $view, array $data = []) use ($output, $notice, $base) {
    file_put_contents($output.'/'.$file.'.html', preg_replace('/(<body[^>]*>)/', '$1'.$notice, view($view, $data + $base)->render(), 1));
};
$render('bookings', 'tim.bookings.index', compact('bookings'));
foreach ($bookings as $booking) {
    $render('booking-'.$booking['id'], 'tim.bookings.show', compact('booking'));
    $decisionContract = ['accept_route' => 'fixture.ops.accept', 'reject_route' => 'fixture.ops.reject', 'parameters' => ['booking' => $booking['id']]];
    $render('connected-'.$booking['id'], 'tim.bookings.show', compact('booking', 'decisionContract'));
}
$render('projects', 'tim.projects.index', compact('proyek'));
foreach ($proyek as $project) {
    $render('project-'.$project['id'], 'tim.projects.show', compact('project'));
}
$render('calendar', 'tim.calendar.index', compact('jadwal'));
$project = $proyek[1];
$riwayatProgres = [['status_label' => 'Berjalan', 'catatan' => 'Riwayat progres simulasi.', 'waktu_pembaruan' => $today->toDateString().' 10:00', 'editor' => 'Editor simulasi']];
$catatanEditor = [['catatan' => 'Catatan Editor simulasi.', 'waktu_pembaruan' => $today->toDateString().' 10:30', 'editor' => 'Editor simulasi']];
$render('project-history', 'tim.projects.show', compact('project', 'riwayatProgres', 'catatanEditor'));
foreach (['bookings' => 'tim.bookings.index', 'booking' => 'tim.bookings.show', 'projects' => 'tim.projects.index', 'project' => 'tim.projects.show', 'calendar' => 'tim.calendar.index'] as $key => $view) {
    $render($key.'-empty', $view);
}
foreach (['owner', 'editor'] as $role) {
    auth()->setUser((new User)->forceFill(['id' => 993, 'name' => 'Pengguna simulasi', 'role' => $role]));
    $render($role.'-bookings', 'tim.bookings.index', compact('bookings'));
}
file_put_contents($output.'/receipt-accepted.html', view('components.tim.operations.decision-receipt', ['bookingId' => 102, 'status' => 'disetujui'])->render());
file_put_contents($output.'/receipt-rejected.html', view('components.tim.operations.decision-receipt', ['bookingId' => 101, 'status' => 'ditolak'])->render());
echo "Operations fixtures rendered without database: $output\n";

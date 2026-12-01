<?php

// Isolated UI fixtures only. No queries, routes, seeders, migrations, or real customer data.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['session.driver' => 'array', 'cache.default' => 'array', 'app.url' => 'http://127.0.0.1:4178']);
Illuminate\Support\Facades\URL::forceRootUrl('http://127.0.0.1:4178');
$request = Illuminate\Http\Request::create('http://127.0.0.1:4178/cek-progres');
$request->setLaravelSession(app('session')->driver());
$request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('cek-progres.form'));
$app->instance('request', $request);
$booking = new App\Models\Booking(['kode_booking' => 'UI-SIMULASI', 'tanggal_diminta' => '2026-12-20', 'status_booking' => 'disetujui', 'lokasi' => 'ALAMAT-PRIVAT-UJI', 'catatan' => 'CATATAN-INTERNAL-UJI']);
$booking->setRelation('paket', new App\Models\PaketLayanan(['nama_paket' => 'Diamond Moment (simulasi)']));
$tahapan = [
    ['judul' => 'Penerimaan booking', 'status_pekerjaan' => 'selesai', 'keterangan' => 'Permintaan dikonfirmasi Admin (simulasi).'],
    ['judul' => 'Sesi foto & video', 'status_pekerjaan' => 'dikerjakan', 'keterangan' => 'Dokumentasi sedang dikerjakan (simulasi).'],
    ['judul' => 'Progres editing', 'status_pekerjaan' => 'belum_dikerjakan', 'keterangan' => 'Editing belum dikerjakan (simulasi).'],
    ['judul' => 'Upload & pengiriman', 'keterangan' => 'Data hasil belum tersedia (simulasi).'],
];
$errors = new Illuminate\Support\ViewErrorBag;
$fixtures = [
    'idle' => compact('errors'),
    'found' => compact('booking', 'tahapan', 'errors'),
    'booking-only' => compact('booking', 'errors'),
    'not-found' => ['pencarianDilakukan' => true, 'errors' => $errors],
];
$output = storage_path('app/progress-ui');
Illuminate\Support\Facades\File::ensureDirectoryExists($output);
$notice = '<p style="margin:0;padding:8px;text-align:center;background:#eee;font:12px sans-serif">SIMULASI PENGUJIAN UI — bukan data booking atau progres operasional.</p>';
foreach ($fixtures as $name => $data) {
    file_put_contents($output.'/'.$name.'.html', preg_replace('/(<body[^>]*>)/', '$1'.$notice, view('pelanggan.cek-progres.form', $data)->render(), 1));
}
echo "Progress UI fixtures rendered without database: $output\n";

<?php

// Render real Blade components with test-only data; never queries or seeds a DB.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['session.driver' => 'array', 'cache.default' => 'array', 'app.url' => 'http://127.0.0.1:4176']);
Illuminate\Support\Facades\URL::forceRootUrl('http://127.0.0.1:4176');
$request = Illuminate\Http\Request::create('http://127.0.0.1:4176/booking');
$request->setLaravelSession(app('session')->driver());
$request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('booking.create'));
$app->instance('request', $request);
$pakets = collect(['Emerald Moment', 'Sapphire Moment', 'Diamond Moment'])->map(function ($name, $index) {
    $paket = new App\Models\PaketLayanan(['nama_paket' => $name, 'aktif' => true, 'harga' => '0.00', 'deskripsi' => '[DEMO] Fixture pengujian UI']);
    $paket->id = 901 + $index;

    return $paket;
});
$data = ['pakets' => $pakets, 'paketTerpilih' => $pakets[0], 'errors' => new Illuminate\Support\ViewErrorBag];
$output = storage_path('app/booking-ui');
Illuminate\Support\Facades\File::ensureDirectoryExists($output);
$notice = '<p style="margin:0;padding:8px;text-align:center;background:#eee;font:12px sans-serif">SIMULASI PENGUJIAN UI — paket dan ketersediaan bukan data operasional.</p>';
foreach (['default' => $data, 'blocked' => $data + ['tanggalTidakTersedia' => [now('Asia/Jakarta')->addDays(2)->toDateString()]], 'empty' => ['pakets' => collect(), 'errors' => new Illuminate\Support\ViewErrorBag]] as $name => $fixture) {
    file_put_contents($output.'/'.$name.'.html', preg_replace('/(<body[^>]*>)/', '$1'.$notice, view('pelanggan.booking.create', $fixture)->render(), 1));
}
session()->put('kode_booking', 'KODE-SIMULASI-UI');
file_put_contents($output.'/receipt.html', view('pelanggan.booking.terkirim')->render());
echo "UI fixtures rendered without database: $output\n";

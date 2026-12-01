<?php

// UI simulation only. Real controllers/DB are not replaced in the application.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['session.driver'=>'array', 'cache.default'=>'array']);
Illuminate\Support\Facades\URL::forceRootUrl('http://127.0.0.1:4186');
$request=Illuminate\Http\Request::create('http://127.0.0.1:4186/');
$request->setLaravelSession(app('session')->driver()); $app->instance('request',$request);
$paket=(new App\Models\PaketLayanan)->forceFill(['id'=>901,'nama_paket'=>'Paket simulasi UI','harga'=>null,'durasi_jam'=>null,'deskripsi'=>'[DEMO] Hanya fixture pengujian terisolasi.','aktif'=>true]);
$pakets=collect([$paket]);
$output=storage_path('app/customer-pages-ui'); Illuminate\Support\Facades\File::ensureDirectoryExists($output);
foreach(['home'=>['pelanggan.beranda','beranda'],'packages'=>['pelanggan.paket.index','paket.index'],'detail'=>['pelanggan.paket.show','paket.show'],'portfolio'=>['pelanggan.portofolio','portofolio.index'],'booking'=>['pelanggan.booking.create','booking.create']] as $file=>[$view,$route]){
    $request->setRouteResolver(fn()=>app('router')->getRoutes()->getByName($route));
    $html=view($view,compact('pakets','paket')+['paketTerpilih'=>$paket])->render();
    file_put_contents($output.'/'.$file.'.html',preg_replace('/(<body[^>]*>)/','$1<p style="margin:0;padding:8px;text-align:center;background:#eee;font:12px sans-serif">SIMULASI UI — paket pengujian, bukan data operasional.</p>',$html,1));
}
echo "Customer page fixtures rendered without database: $output\n";

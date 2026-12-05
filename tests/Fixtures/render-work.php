<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;

// Isolated UI simulation: no database or application routes are changed.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['session.driver' => 'array', 'cache.default' => 'array', 'app.url' => 'http://127.0.0.1:4184']);
URL::forceRootUrl('http://127.0.0.1:4184');
$request = Request::create('http://127.0.0.1:4184/');
$request->setLaravelSession(app('session')->driver());
$app->instance('request', $request);
foreach (['dashboard' => '/dashboard', 'crew' => '/crew', 'member-show' => '/crew/{member}', 'tasks' => '/tasks', 'task-show' => '/tasks/{task}', 'task-progress' => '/tasks/{task}/progress', 'task-results' => '/tasks/{task}/results'] as $key => $uri) {
    app('router')->get($uri, fn () => abort(501))->name('fixture.work.'.$key);
}
foreach (['crew' => '/save/crew', 'progress' => '/save/progress', 'handoff' => '/save/handoff'] as $key => $uri) {
    app('router')->post($uri, fn () => abort(501))->name('fixture.work.save-'.$key);
}
app('router')->getRoutes()->refreshNameLookups();
$teamRoutes = array_combine(['dashboard', 'crew', 'tasks'], array_map(fn ($key) => 'fixture.work.'.$key, ['dashboard', 'crew', 'tasks']));
$workRoutes = array_combine(['member-show', 'task-show', 'task-progress', 'task-results'], array_map(fn ($key) => 'fixture.work.'.$key, ['member-show', 'task-show', 'task-progress', 'task-results']));
$output = storage_path('app/work-ui');
File::ensureDirectoryExists($output);
$notice = '<p style="margin:0;padding:8px;text-align:center;background:#eee;font:12px sans-serif;grid-column:1/-1">SIMULASI UI — bukan akun, kru, progres, atau hasil operasional.</p>';
$render = function ($file, $view, $data = []) use ($output, $notice, $teamRoutes, $workRoutes) {
    file_put_contents($output.'/'.$file.'.html', preg_replace('/(<body[^>]*>)/', '$1'.$notice, view($view, $data + compact('teamRoutes', 'workRoutes') + ['authContract' => []])->render(), 1));
};
file_put_contents($output.'/fixture-avatar.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="240"><rect width="240" height="240" fill="#ded9ef"/><text x="120" y="125" text-anchor="middle" font-family="sans-serif" font-size="23">SIMULASI UI</text></svg>');
$members = [['id' => 995, 'name' => 'Editor simulasi UI', 'role' => 'editor', 'aktif' => true, 'foto_url' => '/fixture-avatar.svg', 'proyek_ringkas' => 'Proyek pengujian UI', 'detail_params' => ['member' => 995]], ['id' => 996, 'name' => 'Admin simulasi UI', 'role' => 'admin', 'aktif' => true, 'detail_params' => ['member' => 996]], ['id' => 997, 'name' => 'Owner simulasi UI', 'role' => 'owner', 'aktif' => false, 'detail_params' => ['member' => 997]]];
$member = $members[0];
auth()->setUser((new User)->forceFill(['id' => 996, 'name' => 'Admin simulasi UI', 'role' => 'admin']));
$render('crew', 'tim.crew.index', compact('members'));
$render('member', 'tim.crew.show', compact('member'));
$memberContract = ['route' => 'fixture.work.save-crew', 'name_field' => 'name'];
$render('member-connected', 'tim.crew.show', compact('member', 'memberContract'));
$render('crew-empty', 'tim.crew.index');
$render('member-empty', 'tim.crew.show');
auth()->setUser((new User)->forceFill(['id' => 996, 'name' => 'Owner simulasi UI', 'role' => 'owner']));
$render('owner-crew', 'tim.crew.index', compact('members'));
auth()->setUser((new User)->forceFill(['id' => 995, 'name' => 'Editor simulasi UI', 'role' => 'editor']));
$task = ['id' => 301, 'pengguna_id' => 995, 'nama_tugas' => 'Editing dokumentasi simulasi', 'nama_proyek' => 'Proyek simulasi UI', 'deskripsi' => 'Brief fixture terisolasi untuk pengujian.', 'deadline' => '2026-12-05', 'status_pekerjaan' => 'dikerjakan', 'persentase_progres' => 40, 'penanggung_jawab' => 'Editor simulasi UI', 'detail_params' => ['task' => 301]];
$tugas = [$task, array_replace($task, ['id' => 302, 'nama_tugas' => 'Tugas selesai simulasi', 'status_pekerjaan' => 'selesai', 'detail_params' => ['task' => 302]]), array_replace($task, ['id' => 303, 'pengguna_id' => 996, 'nama_tugas' => 'RAHASIA PENUGASAN LAIN'])];
$riwayatProgres = [['status_baru' => 'dikerjakan', 'catatan' => 'Catatan Editor simulasi yang sama', 'waktu_pembaruan' => '2026-12-01 10:30', 'editor' => 'Editor simulasi UI']];
$hasilPekerjaan = [['nama' => 'Pratinjau simulasi UI', 'jenis_media' => 'image', 'preview_url' => '/fixture-avatar.svg', 'tautan_hasil' => 'http://127.0.0.1:4184/fixture-avatar.svg', 'status_pengiriman' => 'siap_dikirim', 'waktu_pencatatan' => '2026-12-01 11:00']];
$render('tasks', 'tim.tasks.index', compact('tugas'));
foreach (['task' => 'show', 'progress' => 'progress', 'results' => 'results'] as $key => $view) {
    $render($key, 'tim.tasks.'.$view, compact('task', 'riwayatProgres', 'hasilPekerjaan'));
    $render($key.'-empty', 'tim.tasks.'.$view);
}
$render('tasks-empty', 'tim.tasks.index');
$progressContract = ['route' => 'fixture.work.save-progress', 'percentage_field' => 'ui_percentage'];
$handoffContract = ['route' => 'fixture.work.save-handoff'];
$render('progress-connected', 'tim.tasks.progress', compact('task', 'progressContract', 'riwayatProgres'));
$render('results-connected', 'tim.tasks.results', compact('task', 'handoffContract', 'hasilPekerjaan'));
$task['pengguna_id'] = 996;
$render('unauthorized', 'tim.tasks.progress', compact('task', 'riwayatProgres'));
auth()->setUser((new User)->forceFill(['id' => 996, 'name' => 'Owner simulasi UI', 'role' => 'owner']));
$project = ['id' => 201, 'nama_proyek' => 'Proyek simulasi UI'];
$catatanEditor = $riwayatProgres;
$render('owner-history', 'tim.projects.show', compact('project', 'riwayatProgres', 'catatanEditor'));
foreach (['progress' => ['status' => 'dikerjakan', 'percentage' => 55], 'handoff' => ['link' => 'https://example.org/hasil-simulasi'], 'crew' => ['name' => 'Editor simulasi UI', 'role' => 'editor', 'active' => '1']] as $kind => $values) {
    file_put_contents($output.'/receipt-'.$kind.'.html',view('components.tim.work.receipt',$values + ['targetId' => $kind === 'crew' ? 995 : 301, 'kind' => $kind])->render());
}
echo "Work fixtures rendered without database: $output\n";

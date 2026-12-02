@props(['kind', 'record', 'contract' => [], 'errors' => new \Illuminate\Support\ViewErrorBag])
@php
    $adapter = require resource_path('data/team-work.php');
    $ops = require resource_path('data/team-operations.php');
    $method = in_array($contract['method'] ?? 'POST', ['POST', 'PATCH', 'PUT'], true) ? ($contract['method'] ?? 'POST') : 'POST';
    $endpoint = ($ops['url'])($contract['route'] ?? null, $contract['parameters'] ?? [], $method);
    $percentageField = is_string($contract['percentage_field'] ?? null) && preg_match('/^[a-z][a-z0-9_]{0,63}$/', $contract['percentage_field']) && !in_array($contract['percentage_field'], ['status_pekerjaan', 'catatan', '_token', '_method'], true) ? $contract['percentage_field'] : null;
    $nameField = in_array($contract['name_field'] ?? null, ['name', 'nama'], true) ? $contract['name_field'] : null;
    $ready = $endpoint && isset($record['id']) && ($kind !== 'progress' || $percentageField) && ($kind !== 'crew' || $nameField);
    $errorFields = ['status_pekerjaan' => 'status', 'catatan' => 'note', 'tautan_hasil' => 'link', 'role' => 'role', 'aktif' => 'active'];
    if ($percentageField) $errorFields[$percentageField] = 'percent';
    if ($nameField) $errorFields[$nameField] = 'name';
    $fieldErrors = [];
    foreach ($errorFields as $field => $key) if ($errors->has($field)) $fieldErrors[$key] = $errors->first($field);
    $config = ['kind' => $kind, 'targetId' => $record['id'] ?? null, 'endpoint' => $endpoint, 'ready' => (bool) $ready, 'percentageField' => $percentageField, 'nameField' => $nameField, 'origin' => request()->getSchemeAndHttpHost(),
        'status' => old('status_pekerjaan', $record['status_pekerjaan'] ?? ''), 'percent' => $percentageField ? old($percentageField, $record['persentase_progres'] ?? '') : ($record['persentase_progres'] ?? ''),
        'note' => old('catatan', ''), 'link' => old('tautan_hasil', ''), 'name' => $nameField ? old($nameField, $record['nama'] ?? $record['name'] ?? '') : ($record['nama'] ?? $record['name'] ?? ''),
        'role' => old('role', $record['role'] ?? ''), 'active' => old('aktif', isset($record['aktif']) && is_bool($record['aktif']) ? ($record['aktif'] ? '1' : '0') : ''), 'errors' => $fieldErrors];
@endphp
<section class="team-panel work-form" x-data="workUpdate(@js($config))" aria-labelledby="work-form-title">
    <h2 id="work-form-title">{{ match ($kind) { 'crew' => 'Kelola anggota', 'handoff' => 'Serahkan tautan hasil', default => 'Perbarui progres pekerjaan' } }}</h2>
    @unless ($ready)<p class="work-unavailable">{{ $kind === 'handoff' ? 'Penyerahan hasil belum tersedia.' : 'Layanan penyimpanan belum tersedia.' }}</p>@endunless
    <form x-ref="form" method="POST" @if ($ready) action="{{ $endpoint }}" @else onsubmit="return false" @endif @submit.prevent="submit()" :aria-busy="sending">
        @csrf
        @if ($method !== 'POST')<input type="hidden" name="_method" value="{{ $method }}">@endif
        <fieldset :disabled="sending || saved">
            @if ($kind === 'progress')
                <div class="work-field"><label for="work-status">Status pekerjaan</label><select id="work-status" x-ref="status" name="status_pekerjaan" x-model="status" required aria-describedby="work-status-error" :aria-invalid="Boolean(errors.status)"><option value="">Pilih status</option>@foreach ($adapter['task_statuses'] as $value => $label)<option value="{{ $value }}" @selected($config['status'] === $value)>{{ $label }}</option>@endforeach</select><p id="work-status-error" class="work-field-error" aria-live="polite" x-text="errors.status || ''">{{ $errors->first('status_pekerjaan') }}</p></div>
                <div class="work-field"><label for="work-percent">Persentase progres</label><input id="work-percent" x-ref="percent" @if ($percentageField) name="{{ $percentageField }}" @endif type="number" min="0" max="100" step="1" value="{{ $config['percent'] }}" x-model="percent" required aria-describedby="work-percent-error" :aria-invalid="Boolean(errors.percent)"><p id="work-percent-error" class="work-field-error" aria-live="polite" x-text="errors.percent || ''">{{ $percentageField ? $errors->first($percentageField) : '' }}</p></div>
                <div class="work-field"><label for="work-note">Catatan Editor (opsional)</label><textarea id="work-note" x-ref="note" name="catatan" x-model="note" rows="4" maxlength="2000" aria-describedby="work-note-error" :aria-invalid="Boolean(errors.note)">{{ old('catatan') }}</textarea><p id="work-note-error" class="work-field-error" aria-live="polite" x-text="errors.note || ''">{{ $errors->first('catatan') }}</p></div>
            @elseif ($kind === 'handoff')
                <p class="ops-muted">Simpan tautan Google Drive atau media eksternal. Video tidak diunggah ke server Wevsnap.</p>
                <div class="work-field"><label for="work-link">Tautan hasil</label><input id="work-link" x-ref="link" name="tautan_hasil" type="url" x-model="link" value="{{ old('tautan_hasil') }}" maxlength="2048" placeholder="https://" required aria-describedby="work-link-error" :aria-invalid="Boolean(errors.link)"><p id="work-link-error" class="work-field-error" aria-live="polite" x-text="errors.link || ''">{{ $errors->first('tautan_hasil') }}</p></div>
                <label class="work-link-check"><input x-ref="checkedLink" name="izin_diperiksa" value="1" type="checkbox" x-model="checkedLink" aria-describedby="work-check-error">Saya sudah memeriksa isi dan izin akses tautan.</label><p id="work-check-error" class="work-field-error" aria-live="polite" x-text="errors.checkedLink || ''"></p>
            @elseif ($kind === 'crew')
                <div class="work-field"><label for="work-name">Nama anggota</label><input id="work-name" x-ref="name" @if ($nameField) name="{{ $nameField }}" @endif type="text" x-model="name" value="{{ $config['name'] }}" maxlength="255" required aria-describedby="work-name-error" :aria-invalid="Boolean(errors.name)"><p id="work-name-error" class="work-field-error" aria-live="polite" x-text="errors.name || ''">{{ $nameField ? $errors->first($nameField) : '' }}</p></div>
                <div class="work-field"><label for="work-role">Peran</label><select id="work-role" x-ref="role" name="role" x-model="role" required aria-describedby="work-role-error" :aria-invalid="Boolean(errors.role)"><option value="">Pilih peran</option>@foreach ($adapter['roles'] as $value => $label)<option value="{{ $value }}" @selected($config['role'] === $value)>{{ $label }}</option>@endforeach</select><p id="work-role-error" class="work-field-error" aria-live="polite" x-text="errors.role || ''">{{ $errors->first('role') }}</p></div>
                <div class="work-field"><label for="work-active">Status anggota</label><select id="work-active" x-ref="active" name="aktif" x-model="active" required aria-describedby="work-active-error" :aria-invalid="Boolean(errors.active)"><option value="">Pilih status</option><option value="1" @selected((string) $config['active'] === '1')>Aktif</option><option value="0" @selected((string) $config['active'] === '0')>Nonaktif</option></select><p id="work-active-error" class="work-field-error" aria-live="polite" x-text="errors.active || ''">{{ $errors->first('aktif') }}</p></div>
            @endif
            <button type="{{ $ready ? 'submit' : 'button' }}" @unless ($ready) @click="submit()" @endunless class="team-primary work-submit" x-text="sending ? 'Menyimpan…' : (kind === 'handoff' ? 'Serahkan tautan hasil →' : 'Simpan perubahan')">Simpan perubahan</button>
        </fieldset>
        <p class="work-message" role="status" aria-live="polite" x-text="message"></p>
        <button type="button" class="team-secondary" x-cloak x-show="saved" @click="location.reload()">Muat ulang data terbaru</button>
    </form>
</section>

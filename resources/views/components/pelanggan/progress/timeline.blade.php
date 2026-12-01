@props(['tahapan' => []])
@php
    // Optional public presentation data, pending backend integration. Never derive
    // completion from booking status, stage order, or a default percentage.
    $publicStages = collect($tahapan)->filter(fn ($stage) => is_array($stage) && is_string($stage['judul'] ?? null) && trim($stage['judul']) !== '')->values();
    $labels = ['belum_dikerjakan' => 'Belum dikerjakan', 'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai'];
@endphp
@if ($publicStages->isEmpty())
    <p class="customer-progress-no-stages" role="status">Data progres pengerjaan belum tersedia. Silakan periksa kembali nanti.</p>
@else
    <ol class="customer-progress-timeline" aria-label="Tahapan pengerjaan dari tim Wevsnap">
        @foreach ($publicStages as $stage)
            @php($stageStatus = $stage['status_pekerjaan'] ?? null)
            <li @class(['customer-progress-stage', 'customer-progress-stage-complete' => $stageStatus === 'selesai', 'customer-progress-stage-current' => $stageStatus === 'dikerjakan']) @if ($stageStatus === 'dikerjakan') aria-current="step" @endif>
                <span class="customer-progress-stage-number" aria-hidden="true">{{ $stageStatus === 'selesai' ? '✓' : str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <div class="customer-progress-stage-copy">
                    <h3>{{ $stage['judul'] }}</h3>
                    @if (!empty($stage['keterangan']))<p>{{ $stage['keterangan'] }}</p>@endif
                    <span class="customer-progress-stage-label">{{ $labels[$stageStatus] ?? 'Status belum tersedia' }}</span>
                </div>
            </li>
        @endforeach
    </ol>
@endif

<?php

// View adapters only. The future backend must authorize, scope, and map its data
// before rendering these pages. No queries, statuses, or endpoint names are created.
return [
    'booking_statuses' => ['menunggu_konfirmasi' => 'Menunggu Konfirmasi', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'],
    'project_statuses' => ['belum_dimulai' => 'Belum Dimulai', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'],
    'stages' => ['menunggu_dp' => 'Menunggu DP', 'editing' => 'Editing', 'selesai' => 'Selesai'],
    'url' => static function (?string $name, array $params = [], string $method = 'GET'): ?string {
        $route = app('router')->getRoutes()->getByName($name ?? '');
        if (!$route || !in_array($method, $route->methods(), true)) {
            return null;
        }
        try {
            return route($name, $params);
        } catch (\Illuminate\Routing\Exceptions\UrlGenerationException) {
            return null;
        }
    },
];

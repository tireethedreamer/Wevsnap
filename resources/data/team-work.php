<?php

// Presentation adapters only. Authorized/scoped records and write contracts are
// supplied by the future backend; no queries, accounts, or persistence here.
return [
    'roles' => (require resource_path('data/team.php'))['roles'],
    'task_statuses' => ['belum_dikerjakan' => 'Belum dikerjakan', 'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai'],
    'delivery_statuses' => ['siap_dikirim' => 'Siap dikirim', 'terkirim' => 'Terkirim'],
    'safe_url' => static function ($value): ?string {
        if (!is_string($value) || preg_match('/[\x00-\x20\x7f]/', $value)) return null;
        if (str_starts_with($value, '/') && !str_starts_with($value, '//') && !str_contains($value, '\\')) return url($value);
        if (!filter_var($value, FILTER_VALIDATE_URL)) return null;
        $parts = parse_url($value); $app = parse_url(config('app.url'));
        if (isset($parts['user']) || isset($parts['pass'])) return null;
        if (($parts['scheme'] ?? '') === 'https') return $value;
        $ownOrigin = ($parts['scheme'] ?? '') === ($app['scheme'] ?? '') && ($parts['host'] ?? '') === ($app['host'] ?? '') && ($parts['port'] ?? null) === ($app['port'] ?? null);
        return $ownOrigin && ($parts['scheme'] ?? '') === 'http' ? $value : null;
    },
];

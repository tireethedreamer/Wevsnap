<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Portal Tim — Wevsnap')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts(['dm-sans', 'cormorant-garamond'])
</head>
<body class="team-auth-body">
    <a href="#konten-tim" class="team-skip">Lewati ke konten utama</a>
    @yield('content')
</body>
</html>

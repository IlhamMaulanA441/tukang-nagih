<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Tukang Nagih' }} | Tukang Nagih</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @include('partials.filters')

    {{-- Halaman publik merender .halaman sendiri supaya bisa memasang kelas mood. --}}
    {{ $slot }}
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Patungan' }} | Tukang Nagih</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @include('partials.filters')

    <div class="halaman">
        <header class="kepala">
            <a href="{{ route('bills.index') }}" class="judul-buku">Tukang Nagih</a>

            <nav class="menu-tulis" aria-label="Menu utama">
                <a href="{{ route('bills.index') }}" @class(['aktif' => request()->routeIs('bills.*')])>Patungan</a>

                @can('manage-users')
                    <a href="{{ route('users.index') }}" @class(['aktif' => request()->routeIs('users.*')])>Kelola akun</a>
                @endcan

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link-tulis">Keluar ({{ auth()->user()->name }})</button>
                </form>
            </nav>
        </header>

        <main>
            {{ $slot }}
        </main>
    </div>
</body>
</html>

<div class="halaman">
    <p class="judul-buku" aria-hidden="true">Tukang Nagih</p>

    <h1 class="mt-6">Masuk dulu, baru nagih.</h1>
    <p class="catatan mt-2">Akun dibuatin Admin. Belum punya? Minta ke yang ngurus.</p>

    @if (session('pesan'))
        <p class="coretan" role="alert">{{ session('pesan') }}</p>
    @endif

    <form wire:submit="login" class="mt-8 grid gap-6 max-w-md">
        <div>
            <label for="email" class="label-tulis">Email</label>
            <input id="email" type="email" wire:model="email" class="isian" autocomplete="username" autofocus>
            @error('email') <p class="coretan" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="label-tulis">Password</label>
            <input id="password" type="password" wire:model="password" class="isian" autocomplete="current-password">
            @error('password') <p class="coretan" role="alert">{{ $message }}</p> @enderror
        </div>

        <label class="pilih">
            <input type="checkbox" wire:model="remember" class="lingkar">
            <span>Inget gue di HP ini</span>
        </label>

        <div>
            <button type="submit" class="tombol tombol-utama" wire:loading.attr="disabled">Masuk</button>
        </div>
    </form>
</div>

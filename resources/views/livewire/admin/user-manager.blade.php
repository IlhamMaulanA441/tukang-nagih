<div>
    <h1 class="mb-2">Kelola akun</h1>
    <p class="catatan mb-6">Buat akun buat temen yang lagi nalangin. Host cuma bisa ngurus patungannya sendiri.</p>

    @if (session('pesan'))
        <p class="stabilo mb-6" role="status">{{ session('pesan') }}</p>
    @endif

    <form wire:submit="createUser" class="grid gap-5 max-w-lg mb-10">
        <h2>Buat akun baru</h2>

        <div>
            <label for="name" class="label-tulis">Nama</label>
            <input id="name" type="text" wire:model="name" class="isian" autocomplete="off">
            @error('name') <p class="coretan" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="label-tulis">Email</label>
            <input id="email" type="email" wire:model="email" class="isian" autocomplete="off">
            @error('email') <p class="coretan" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="label-tulis">Password sementara (minimal 8 karakter)</label>
            <input id="password" type="text" wire:model="password" class="isian" autocomplete="off">
            @error('password') <p class="coretan" role="alert">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="role" class="label-tulis">Jadi apa</label>
            <select id="role" wire:model="role" class="isian">
                <option value="host">Host (ngurus patungannya sendiri)</option>
                <option value="admin">Admin (plus kelola akun)</option>
            </select>
        </div>

        <div>
            <button type="submit" class="tombol tombol-utama" wire:loading.attr="disabled">Buat akun</button>
        </div>
    </form>

    <h2 class="mb-2">Daftar akun</h2>

    <ul class="list-none p-0 m-0">
        @foreach ($users as $user)
            <li class="baris" wire:key="user-{{ $user->id }}">
                <div>
                    <span class="tulis text-2xl font-bold">{{ $user->name }}</span>
                    <span class="catatan block">
                        {{ $user->email }}, {{ $user->role === 'admin' ? 'Admin' : 'Host' }}
                    </span>
                </div>

                <span class="tulis text-xl" @if (! $user->is_active) style="color: var(--color-margin)" @endif>
                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>

                <div class="aksi">
                    <button type="button" class="link-tulis" wire:click="bukaReset({{ $user->id }})">Reset password</button>

                    @if ($user->id !== auth()->id())
                        <button type="button" class="link-tulis {{ $user->is_active ? 'bahaya' : '' }}"
                                wire:click="toggleActive({{ $user->id }})"
                                @if ($user->is_active) wire:confirm="Nonaktifin akun {{ $user->name }}? Dia nggak bisa login lagi, tapi histori patungannya tetap ada." @endif>
                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan lagi' }}
                        </button>
                    @endif
                </div>

                @if ($resettingId === $user->id)
                    <form wire:submit="resetPassword" class="basis-full grid gap-2 pt-2 max-w-md">
                        <label for="np-{{ $user->id }}" class="label-tulis">Password baru untuk {{ $user->name }}</label>
                        <input id="np-{{ $user->id }}" type="text" wire:model="newPassword" class="isian" autocomplete="off" autofocus>
                        @error('newPassword') <p class="coretan" role="alert">{{ $message }}</p> @enderror
                        <div><button type="submit" class="tombol">Simpan password</button></div>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
</div>

<div>
    <div class="flex flex-wrap items-end justify-between gap-3 mb-2">
        <h1>{{ $bill->title }}</h1>
        <a href="{{ route('bills.edit', $bill) }}" class="link-tulis">Ubah patungan</a>
    </div>

    <p class="mb-6">
        Tenggat {{ $bill->due_at->translatedFormat('l, j F Y, H:i') }}.
        Pajak, service, dan diskon bersih: {{ \App\Support\Rupiah::format($bill->netExtra()) }}.
    </p>

    @if (session('pesan'))
        <p class="stabilo mb-6" role="status">{{ session('pesan') }}</p>
    @endif

    {{-- LINK & QR --}}
    <section class="nota mb-10" aria-labelledby="judul-bagikan">
        <h2 id="judul-bagikan">Bagiin ke temen</h2>

        @if ($qr)
            <div class="qr" role="img" aria-label="QR code link patungan">{!! $qr !!}</div>
        @endif

        <div>
            <label for="link-publik" class="label-tulis">Link patungan</label>
            <input id="link-publik" type="text" readonly value="{{ $url }}" class="isian" style="font-size: 1.1rem" onfocus="this.select()">
        </div>

        <div x-data="{ ok: false }">
            <button type="button" class="tombol"
                    x-on:click="navigator.clipboard.writeText(@js($url)); ok = true; setTimeout(() => ok = false, 2000)"
                    x-text="ok ? 'Link disalin' : 'Salin link'">Salin link</button>
        </div>

        @if ($bill->receiptUrl())
            <details>
                <summary class="link-tulis">Lihat foto struk</summary>
                <img src="{{ $bill->receiptUrl() }}" alt="Foto struk" loading="lazy" class="mt-3 max-w-full w-80 bg-white p-2">
            </details>
        @endif
    </section>

    {{-- SELF-CLAIM: KUNCI PILIHAN MENU --}}
    @if ($bill->is_self_claim)
        <section class="mb-10" aria-labelledby="judul-kunci">
            <div class="flex flex-wrap items-center gap-4 mb-1">
                <h2 id="judul-kunci">Pilihan menu</h2>
                @if ($bill->is_locked)
                    <span class="cap cap-telat cap-kecil">Terkunci</span>
                @endif
            </div>

            <p class="mb-3">
                @if ($bill->is_locked)
                    Pilihan menu udah dikunci. Teman nggak bisa ngubah centangannya lagi, dan Tukang Nagih otomatis boleh jalan.
                @else
                    Teman masih bisa centang menu sendiri lewat link di atas. <strong>Tukang Nagih otomatis nunggu sampai pilihan dikunci.</strong>
                @endif
            </p>

            @if ($unclaimed->isNotEmpty())
                <div class="kotak-putus mb-4" role="alert">
                    <p class="tulis text-2xl">Masih ada menu belum bertuan</p>
                    <p class="catatan mb-2">
                        Total tagihan semua teman belum nyampe total struk. Selisihnya
                        {{ \App\Support\Rupiah::format($unclaimed->sum('price')) }} (belum termasuk pajak dan service-nya).
                    </p>
                    <ul class="list-none p-0 m-0">
                        @foreach ($unclaimed as $item)
                            <li>{{ $item->name }} <span class="catatan">({{ \App\Support\Rupiah::format($item->price) }})</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <button type="button" class="tombol {{ $bill->is_locked ? '' : 'tombol-utama' }}" wire:click="toggleLock"
                    @unless ($bill->is_locked)
                        @if ($unclaimed->isNotEmpty())
                            wire:confirm="Masih ada {{ $unclaimed->count() }} menu yang belum bertuan. Tetap kunci pilihan menu?"
                        @endif
                    @endunless>
                {{ $bill->is_locked ? 'Buka Kunci Menu' : 'Kunci Pilihan Menu' }}
            </button>
        </section>
    @endif

    {{-- TUKANG NAGIH --}}
    <section class="mb-10">
        <h2 class="mb-1">Tukang Nagih otomatis</h2>
        <p class="mb-2">
            Lagi <strong>{{ $bill->is_nagih_active ? 'nyala' : 'mati' }}</strong>.
            Setelah tenggat lewat, WA dikirim paling sering sekali sehari ke yang belum bayar dan punya nomor WA.
            @if ($bill->is_self_claim && ! $bill->is_locked)
                Karena mode self-claim, pengiriman baru mulai setelah pilihan menu dikunci.
            @endif
        </p>
        <button type="button" class="link-tulis" wire:click="toggleNagih">
            {{ $bill->is_nagih_active ? 'Matiin' : 'Nyalain' }}
        </button>
    </section>

    {{-- DAFTAR TEMAN --}}
    <section class="mb-12">
        <h2 class="mb-2">Siapa udah bayar</h2>

        <ul class="list-none p-0 m-0">
            @foreach ($rows as $row)
                @php($p = $row['p'])
                <li class="baris" wire:key="row-{{ $p->id }}">
                    <div>
                        <span class="tulis text-3xl font-bold">{{ ucfirst($p->name) }}</span>
                        <span class="block">
                            @if ($p->status === 'paid')
                                Lunas
                            @elseif ($p->status === 'pending_verification')
                                <span class="stabilo">Bilang udah bayar. Cek mutasi, terus tandai lunas.</span>
                            @elseif ($bill->is_self_claim && $row['menu'] === 0)
                                Belum milih menu
                            @else
                                Belum bayar
                            @endif
                        </span>
                        <span class="catatan block">
                            @if ($bill->is_self_claim && $row['menu'] > 0)
                                Milih {{ $row['menu'] }} menu.
                            @endif
                            @if ($p->whatsapp_number)
                                WA {{ $p->whatsapp_number }}.
                            @else
                                Belum ada nomor WA.
                            @endif
                            @if ($p->reminder_count > 0)
                                Udah diingetin {{ $p->reminder_count }} kali, terakhir {{ $p->last_reminded_at?->translatedFormat('j F, H:i') }}.
                            @endif
                        </span>
                    </div>

                    <span class="nominal">{{ \App\Support\Rupiah::format($row['total']) }}</span>

                    <div class="aksi">
                        @if ($p->status === 'paid')
                            <button type="button" class="link-tulis" wire:click="markUnpaid({{ $p->id }})">Batalin lunas</button>
                        @else
                            <button type="button" class="tombol tombol-utama" wire:click="markPaid({{ $p->id }})">Tandai lunas</button>
                            <a href="{{ $row['wa'] }}" target="_blank" rel="noopener" class="link-tulis">Nagih manual via WA</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    <section>
        <button type="button" class="link-tulis bahaya"
                wire:click="deleteBill"
                wire:confirm="Hapus patungan {{ $bill->title }}? Semua rincian dan status bayar ikut hilang.">
            Hapus patungan ini
        </button>
    </section>
</div>

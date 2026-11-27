@if (! $participant)

    {{-- ============ GERBANG NAMA ============ --}}
    <div class="halaman">
        <p class="catatan">{{ $bill->title }}</p>

        <h1 class="mt-2 sapaan sapaan-masuk">Masukan nama lu:</h1>

        <form wire:submit="verifyName" class="mt-8 max-w-md">
            <label for="nama" class="sr-only">Nama panggilan</label>
            <input id="nama" type="text" wire:model="inputName" class="isian"
                   autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="30" autofocus>

            @error('inputName') <p class="coretan" role="alert">{{ $message }}</p> @enderror

            <div class="mt-6">
                <button type="submit" class="tombol tombol-utama" wire:loading.attr="disabled">Buka tagihan gue</button>
            </div>
        </form>

        <p class="catatan mt-8">Huruf doang, tanpa spasi atau angka. Besar kecil huruf bebas.</p>
    </div>

@else

    {{-- ============ TAGIHAN ============ --}}
    @php
        $nama = ucfirst($participant->name);
        $rp = fn ($n) => \App\Support\Rupiah::format($n);
        $belumMilih = $claimMode && $hitung['grand_total'] <= 0;
    @endphp

    <div class="halaman mood-{{ $mood }}">
        <p class="catatan">{{ $bill->title }}</p>

        <h1 class="mt-2 sapaan sapaan-masuk">
            @if ($belumMilih)
                Halo {{ $nama }},<br>centang menu yang lo pesan:
            @else
                @switch ($mood)
                    @case ('santai')
                        Halo {{ $nama }},<br>nih tagihan lo segini:
                        @break
                    @case ('ramah')
                        <svg class="bintang" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 3l2.4 5.6 6 .6-4.6 4 1.4 6L12 16.2 6.8 19.2l1.4-6-4.6-4 6-.6z"/></svg>
                        {{ $nama }}, sekadar ngingetin ya.<br>Tagihan lo segini:
                        @break
                    @case ('nyindir')
                        Saldo <s>aman</s>, {{ $nama }}?<br>Struknya masih nungguin:
                        @break
                    @case ('tegas')
                        Woi {{ $nama }}.<br>Udah telat. Lunasin.
                        @break
                    @case ('dicek')
                        Oke {{ $nama }},<br>nunggu yang nalangin ngecek.
                        @break
                    @case ('lunas')
                        Beres, {{ $nama }}.<br>Makasih.
                        @break
                @endswitch
            @endif
        </h1>

        <p class="mt-3">
            @if ($mood === 'santai')
                Bayar sebelum {{ $bill->due_at->translatedFormat('l, j F, H:i') }}.
            @elseif (in_array($mood, ['ramah', 'nyindir', 'tegas'], true))
                Tenggatnya {{ $bill->due_at->translatedFormat('l, j F, H:i') }}. Udah lewat {{ max(1, $hariTelat) }} hari.
            @endif
        </p>

        {{-- Foto struk asli --}}
        @if ($bill->receiptUrl())
            <details class="mt-6">
                <summary class="link-tulis">Intip foto struk asli</summary>
                <img src="{{ $bill->receiptUrl() }}" alt="Foto struk asli" loading="lazy"
                     class="mt-3 max-w-full w-96 bg-white p-2">
            </details>
        @endif

        @if ($claimMode)

            {{-- ============ SELF-CLAIM: CENTANG MENU ============ --}}
            <section class="mt-8" aria-labelledby="judul-menu">
                <h2 id="judul-menu" class="mb-1">Centang yang lo pesan</h2>
                <p class="catatan mb-2">Menu yang dimakan bareng, centang juga. Nanti dibagi rata sama yang ikut centang.</p>

                @error('claim') <p class="coretan" role="alert">{{ $message }}</p> @enderror

                <ul class="list-none p-0 m-0">
                    @foreach ($bill->items as $item)
                        @php
                            $mine = $item->participants->contains('id', $participant->id);
                            $jumlah = $item->participants->count();
                            $bareng = $item->participants
                                ->where('id', '!=', $participant->id)
                                ->pluck('name')
                                ->map(fn ($n) => ucfirst($n));
                        @endphp

                        <li wire:key="klaim-{{ $item->id }}-{{ $mine ? 1 : 0 }}-{{ $jumlah }}">
                            <label class="baris baris-menu {{ $mine ? 'dicentang' : '' }}">
                                <span class="flex items-center gap-3">
                                    <input type="checkbox" class="lingkar" @checked($mine)
                                           wire:click="toggleItemClaim({{ $item->id }})">
                                    <span>
                                        {{ $item->name }}
                                        @if ($bareng->isNotEmpty())
                                            <span class="catatan block">bareng: {{ $bareng->join(', ') }}</span>
                                        @endif
                                    </span>
                                </span>

                                <span class="text-right">
                                    @if ($mine)
                                        <span class="nominal">{{ $rp($item->price / max(1, $jumlah)) }}</span>
                                        @if ($jumlah > 1)
                                            <span class="catatan block">patungan ber-{{ $jumlah }} dari {{ $rp($item->price) }}</span>
                                        @endif
                                    @else
                                        <span class="nominal" style="opacity: 0.55">{{ $rp($item->price) }}</span>
                                    @endif
                                </span>
                            </label>
                        </li>
                    @endforeach
                </ul>

                @if ($hitung['extra_cost'] != 0)
                    <div class="baris">
                        <span>Pajak, service, diskon <span class="catatan">(sesuai porsi lo)</span></span>
                        <span class="nominal">{{ $rp($hitung['extra_cost']) }}</span>
                    </div>
                @endif
            </section>

            @if ($unclaimed->isNotEmpty())
                <div class="kotak-putus mt-6" role="note">
                    <p class="tulis text-2xl">Menu belum bertuan</p>
                    <p class="catatan mb-2">Belum ada yang ngaku. Cek lagi di meja, jangan sampai ada pesanan yang nyangkut:</p>
                    <ul class="list-none p-0 m-0">
                        @foreach ($unclaimed as $item)
                            <li>{{ $item->name }} <span class="catatan">({{ $rp($item->price) }})</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif

        @else

            {{-- ============ RINCIAN (mode biasa, atau sudah dikonfirmasi/dikunci) ============ --}}
            <section class="mt-8" aria-label="Rincian tagihan">
                @forelse ($hitung['items'] as $item)
                    <div class="baris">
                        <span>
                            {{ $item['name'] }}
                            @if ($item['shared_with'] > 1)
                                <span class="catatan">(dibagi {{ $item['shared_with'] }} orang)</span>
                            @endif
                        </span>
                        <span class="nominal">{{ $rp($item['user_price']) }}</span>
                    </div>
                @empty
                    <p class="catatan">Belum ada menu yang kecentang atas nama lo.</p>
                @endforelse

                @if ($hitung['extra_cost'] != 0)
                    <div class="baris">
                        <span>Pajak, service, diskon <span class="catatan">(sesuai porsi lo)</span></span>
                        <span class="nominal">{{ $rp($hitung['extra_cost']) }}</span>
                    </div>
                @endif
            </section>

            @if ($bill->is_self_claim && $bill->is_locked && $participant->status === 'unpaid')
                <p class="catatan mt-3">Pilihan menu udah dikunci yang nalangin. Kalau ada yang salah, kabarin dia.</p>
            @endif

        @endif

        {{-- Total --}}
        <section class="mt-8" aria-label="Total tagihan">
            <p class="catatan">Total lo</p>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                @if ($mood === 'tegas' || $mood === 'nyindir')
                    <svg class="panah" width="52" height="30" viewBox="0 0 52 30" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 20c10-14 24-14 44-6M46 14l-9-7M46 14l-8 10"/></svg>
                @endif

                <p class="nominal-besar {{ $mood === 'lunas' ? '' : 'stabilo' }}">
                    {{ $rp($hitung['grand_total']) }}
                    <span class="lingkaran-tegas" aria-hidden="true"></span>
                    <span class="lingkaran-tegas kedua" aria-hidden="true"></span>
                </p>

                @if ($mood === 'lunas')
                    <span class="cap cap-lunas">Lunas</span>
                @elseif ($mood === 'dicek')
                    <span class="cap {{ $capBaru ? 'cap-baru' : '' }}">Lunas?</span>
                @elseif ($mood === 'tegas')
                    <span class="cap cap-telat">Belum lunas</span>
                @endif
            </div>
        </section>

        {{-- Cara bayar --}}
        @if ($mood !== 'lunas')
            <section class="mt-10" aria-label="Cara bayar">
                <h2 class="mb-2">Transfer ke</h2>
                <p class="tulis text-2xl whitespace-pre-line">{{ $bill->payment_info }}</p>

                @if ($bill->qrisUrl())
                    <img src="{{ $bill->qrisUrl() }}" alt="QRIS pembayaran" class="mt-4 max-w-xs w-full bg-white p-2">
                @endif
            </section>
        @endif

        {{-- Aksi --}}
        @if ($participant->status === 'unpaid')
            <section class="mt-10">
                @unless ($claimMode)
                    @error('claim') <p class="coretan mb-2" role="alert">{{ $message }}</p> @enderror
                @endunless

                <button type="button" class="tombol tombol-utama"
                        wire:click="confirmPaid"
                        wire:confirm="Beneran udah transfer {{ $rp($hitung['grand_total']) }}?"
                        @disabled($hitung['grand_total'] <= 0)>
                    Konfirmasi Sudah Bayar
                </button>

                @if ($hitung['grand_total'] <= 0)
                    <p class="catatan mt-2">Centang dulu menu yang lo pesan, baru bisa konfirmasi.</p>
                @else
                    <p class="catatan mt-2">
                        Yang nalangin bakal ngecek, terus nandain lunas.
                        @if ($claimMode) Setelah konfirmasi, pilihan menu lo dikunci. @endif
                    </p>
                @endif
            </section>

            @if (blank($participant->whatsapp_number))
                <section class="mt-10 max-w-md">
                    <form wire:submit="saveWa">
                        <label for="wa" class="label-tulis">Mau diingetin otomatis lewat WA kalau kelupaan? Masukin nomor WA lo.</label>
                        <input id="wa" type="tel" wire:model="inputWa" class="isian" placeholder="0812..." autocomplete="tel">
                        @error('inputWa') <p class="coretan" role="alert">{{ $message }}</p> @enderror
                        <div class="mt-4"><button type="submit" class="tombol">Simpan nomor</button></div>
                    </form>
                </section>
            @endif
        @elseif ($participant->status === 'pending_verification')
            <p class="mt-8">Konfirmasi lo udah masuk. Tinggal nunggu yang nalangin ngecek.</p>
        @endif

        <p class="mt-12 catatan">
            Bukan {{ $nama }}?
            <button type="button" class="link-tulis" wire:click="keluar">Ganti nama</button>
        </p>
    </div>

@endif

<div>
    <h1 class="mb-6">{{ $bill ? 'Ubah patungan' : 'Patungan baru' }}</h1>

    <form wire:submit="save" class="grid gap-10">

        {{-- STRUK (AI) --}}
        <section class="klip" aria-labelledby="judul-struk">
            <h2 id="judul-struk">Foto struk</h2>
            <p class="catatan">Foto atau unggah struk kasir. AI bakal baca menu, harga, pajak, service, dan diskon, terus ngisiin form di bawah.</p>

            <div>
                <label for="receiptPhoto" class="sr-only">Foto struk</label>
                <input id="receiptPhoto" type="file" wire:model="receiptPhoto" accept="image/*">
            </div>

            <p class="tulis text-2xl" wire:loading wire:target="receiptPhoto" role="status">
                AI sedang membaca tulisan struk...
            </p>

            @if ($scanError)
                <p class="coretan" role="alert">{{ $scanError }} Form di bawah tetap bisa lu isi manual.</p>
            @endif

            @if ($scanInfo)
                <p class="stabilo" role="status">{{ $scanInfo }}</p>
            @endif

            @error('receiptPhoto') <p class="coretan" role="alert">{{ $message }}</p> @enderror

            @if ($receiptPhoto)
                <p class="catatan">Dipilih: {{ $receiptPhoto->getClientOriginalName() }}</p>
            @elseif ($existingReceipt)
                <p class="catatan">Struk udah tersimpan. Unggah lagi buat gantinya.</p>
            @endif

            @if ($bill)
                <p class="catatan">Hati-hati: scan ulang bakal ngeganti semua daftar menu di bawah, dan pilihan menu yang udah dicentang temen ikut hilang.</p>
            @endif
        </section>

        {{-- ACARA --}}
        <section class="grid gap-5">
            <h2>Acaranya</h2>

            <div>
                <label for="title" class="label-tulis">Judul acara</label>
                <input id="title" type="text" wire:model="title" class="isian" placeholder="Makan Suki" autocomplete="off">
                @error('title') <p class="coretan" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="paymentInfo" class="label-tulis">Transfer ke mana (rekening atau e-wallet)</label>
                <textarea id="paymentInfo" wire:model="paymentInfo" class="isian" placeholder="BCA 1234567890 a.n. Budi"></textarea>
                @error('paymentInfo') <p class="coretan" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="qris" class="label-tulis">Gambar QRIS (opsional, maksimal 2 MB)</label>
                <input id="qris" type="file" wire:model="qris" accept="image/*">
                @if ($qris)
                    <p class="catatan mt-1">Dipilih: {{ $qris->getClientOriginalName() }}</p>
                @elseif ($existingQris)
                    <p class="catatan mt-1">Udah ada QRIS tersimpan. Pilih file baru buat gantinya.</p>
                @endif
                <p class="catatan" wire:loading wire:target="qris">Lagi ngunggah...</p>
                @error('qris') <p class="coretan" role="alert">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="dueAt" class="label-tulis">Tenggat bayar</label>
                <input id="dueAt" type="datetime-local" wire:model="dueAt" class="isian">
                @error('dueAt') <p class="coretan" role="alert">{{ $message }}</p> @enderror
            </div>

            <label class="pilih">
                <input type="checkbox" wire:model.live="isSelfClaim" class="lingkar">
                <span>Izinkan teman centang menu sendiri (Self-Claim)</span>
            </label>
            <p class="catatan -mt-3">
                @if ($isSelfClaim)
                    Lu nggak perlu nentuin siapa makan apa. Tiap teman buka link, lalu centang menunya sendiri. Habis itu kunci pilihannya di halaman detail.
                @else
                    Lu sendiri yang nentuin siapa makan apa di bagian menu di bawah.
                @endif
            </p>

            <label class="pilih">
                <input type="checkbox" wire:model="isNagihActive" class="lingkar">
                <span>Nyalain Tukang Nagih otomatis lewat WA</span>
            </label>
        </section>

        {{-- TEMAN --}}
        <section>
            <h2 class="mb-1">Yang ikut</h2>
            <p class="catatan mb-3">Nama cuma huruf a-z, tanpa spasi. Temen ngetik nama ini sendiri buat buka tagihannya. Nomor WA boleh dikosongin, temen bisa isi sendiri.</p>

            @error('participants') <p class="coretan" role="alert">{{ $message }}</p> @enderror

            <ul class="list-none p-0 m-0">
                @foreach ($participants as $i => $p)
                    <li class="baris items-end" wire:key="p-{{ $p['key'] }}">
                        <div class="flex-1 min-w-36">
                            <label for="pn-{{ $p['key'] }}" class="label-tulis">Nama</label>
                            <input id="pn-{{ $p['key'] }}" type="text" wire:model.blur="participants.{{ $i }}.name" class="isian" autocomplete="off" autocapitalize="none">
                            @error("participants.$i.name") <p class="coretan" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex-1 min-w-40">
                            <label for="pw-{{ $p['key'] }}" class="label-tulis">Nomor WA</label>
                            <input id="pw-{{ $p['key'] }}" type="tel" wire:model="participants.{{ $i }}.wa" class="isian" placeholder="0812..." autocomplete="off">
                            @error("participants.$i.wa") <p class="coretan" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <button type="button" class="link-tulis bahaya" wire:click="removeParticipant({{ $i }})">Hapus</button>
                    </li>
                @endforeach
            </ul>

            <button type="button" class="link-tulis mt-3" wire:click="addParticipant">+ tambah teman</button>
        </section>

        {{-- MENU --}}
        <section>
            <h2 class="mb-1">Menu dan harganya</h2>
            <p class="catatan mb-3">
                @if ($isSelfClaim)
                    Isi harga per porsi. Menu yang dimakan rame-rame (misal satu ikan bakar) cukup satu baris, nanti dibagi rata sama yang centang.
                @else
                    Isi harga total tiap menu. Kalau dimakan bareng, centang semua yang makan, nanti dibagi rata.
                @endif
            </p>

            @error('items') <p class="coretan" role="alert">{{ $message }}</p> @enderror

            <ul class="list-none p-0 m-0">
                @foreach ($items as $i => $item)
                    <li class="baris items-end" wire:key="i-{{ $item['key'] }}">
                        <div class="flex-1 min-w-40">
                            <label for="in-{{ $item['key'] }}" class="label-tulis">Menu</label>
                            <input id="in-{{ $item['key'] }}" type="text" wire:model="items.{{ $i }}.name" class="isian" autocomplete="off">
                            @error("items.$i.name") <p class="coretan" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div class="w-40">
                            <label for="ip-{{ $item['key'] }}" class="label-tulis">Harga (Rp)</label>
                            <input id="ip-{{ $item['key'] }}" type="number" inputmode="numeric" min="0" wire:model.live.debounce.500ms="items.{{ $i }}.price" class="isian">
                            @error("items.$i.price") <p class="coretan" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <button type="button" class="link-tulis bahaya" wire:click="removeItem({{ $i }})">Hapus</button>

                        @unless ($isSelfClaim)
                            <fieldset class="basis-full pt-1">
                                <legend class="label-tulis">Siapa yang makan</legend>
                                @forelse ($participants as $p)
                                    <label class="pilih" wire:key="e-{{ $item['key'] }}-{{ $p['key'] }}">
                                        <input type="checkbox" class="lingkar" value="{{ $p['key'] }}" wire:model.live="items.{{ $i }}.eaters">
                                        <span>{{ $p['name'] !== '' ? ucfirst(strtolower($p['name'])) : '...' }}</span>
                                    </label>
                                @empty
                                    <span class="catatan">Tambahin teman dulu.</span>
                                @endforelse
                                @error("items.$i.eaters") <p class="coretan" role="alert">{{ $message }}</p> @enderror
                            </fieldset>
                        @endunless
                    </li>
                @endforeach
            </ul>

            <button type="button" class="link-tulis mt-3" wire:click="addItem">+ tambah menu</button>
        </section>

        {{-- PAJAK --}}
        <section class="grid gap-5">
            <h2>Pajak, service, diskon</h2>
            <p class="catatan -mt-3">Biaya tambahan dibagi sesuai porsi belanja masing-masing, bukan dibagi rata.</p>

            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <label for="taxAmount" class="label-tulis">Pajak PB1 (Rp)</label>
                    <input id="taxAmount" type="number" inputmode="numeric" min="0" wire:model.live.debounce.500ms="taxAmount" class="isian">
                    @error('taxAmount') <p class="coretan" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="serviceAmount" class="label-tulis">Service charge (Rp)</label>
                    <input id="serviceAmount" type="number" inputmode="numeric" min="0" wire:model.live.debounce.500ms="serviceAmount" class="isian">
                    @error('serviceAmount') <p class="coretan" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="discountAmount" class="label-tulis">Diskon (Rp)</label>
                    <input id="discountAmount" type="number" inputmode="numeric" min="0" wire:model.live.debounce.500ms="discountAmount" class="isian">
                    @error('discountAmount') <p class="coretan" role="alert">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- HASIL --}}
        <section>
            <h2 class="mb-1">Hasilnya per orang</h2>

            @if ($isSelfClaim)
                <p class="catatan">Di mode self-claim, hitungannya muncul di halaman tiap teman waktu mereka centang menu.</p>
            @else
                <p class="catatan mb-2">Hitungan langsung, berubah tiap lo ngisi.</p>

                <ul class="list-none p-0 m-0">
                    @foreach ($this->preview as $row)
                        <li class="baris">
                            <span class="tulis text-2xl">{{ $row['name'] }}</span>
                            <span class="nominal">{{ \App\Support\Rupiah::format($row['total']) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="flex flex-wrap items-center gap-6">
            <button type="submit" class="tombol tombol-utama" wire:loading.attr="disabled" wire:target="save,receiptPhoto">
                {{ $bill ? 'Simpan perubahan' : 'Simpan & Buat Link/QR' }}
            </button>

            <a href="{{ $bill ? route('bills.show', $bill) : route('bills.index') }}" class="link-tulis">Batal</a>
        </div>
    </form>
</div>

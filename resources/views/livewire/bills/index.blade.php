<div>
    <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
        <h1>Patungan lo</h1>
        <a href="{{ route('bills.create') }}" class="tombol tombol-utama">Buat patungan baru</a>
    </div>

    @if (session('pesan'))
        <p class="stabilo mb-6" role="status">{{ session('pesan') }}</p>
    @endif

    @forelse ($bills as $bill)
        @if ($loop->first)
            <ul class="tumpukan">
        @endif

        <li>
            <a href="{{ route('bills.show', $bill) }}" class="lembar">
                <span class="tulis block text-3xl font-bold leading-tight">{{ $bill->title }}</span>

                <span class="block mt-1">
                    Tenggat {{ $bill->due_at->translatedFormat('j F Y, H:i') }}
                    @if ($bill->due_at->isPast() && $bill->unpaid_count > 0)
                        <span class="tulis text-xl" style="color: var(--color-margin)">sudah lewat</span>
                    @endif
                </span>

                <span class="block mt-2 tulis text-2xl">
                    @if ($bill->participants_count === 0)
                        Belum ada teman
                    @else
                        {{ $bill->paid_count }} lunas,
                        {{ $bill->pending_count }} nunggu dicek,
                        {{ $bill->unpaid_count }} belum bayar
                    @endif
                </span>

                @if ($bill->participants_count > 0 && $bill->paid_count === $bill->participants_count)
                    <span class="cap cap-lunas cap-kecil absolute right-3 top-3">Lunas</span>
                @endif
            </a>
        </li>

        @if ($loop->last)
            </ul>
        @endif
    @empty
        <div class="baris" style="border-bottom-style: dashed">
            <p class="tulis text-2xl">Belum ada patungan. Buat yang pertama.</p>
        </div>
    @endforelse
</div>

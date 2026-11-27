<?php

namespace App\Livewire\Public;

use App\Models\Bill;
use App\Models\Participant;
use App\Services\SplitBillCalculator;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.public')]
#[Title('Tagihan lo')]
class BillPortal extends Component
{
    public string $uuid;
    public string $inputName = '';
    public string $inputWa = '';
    public bool $capBaru = false;

    public function mount(string $uuid): void
    {
        $this->uuid = $uuid;

        // 404 kalau link-nya ngawur.
        $this->bill();
    }

    protected function bill(): Bill
    {
        return Bill::where('uuid', $this->uuid)->firstOrFail();
    }

    /**
     * Partisipan yang sedang "terbuka" di sesi browser ini.
     * Selalu diverifikasi ulang dari DB, tidak pernah dipercaya dari state komponen.
     */
    protected function participant(): ?Participant
    {
        $id = session("unlocked_bill_{$this->uuid}");

        if (! $id) {
            return null;
        }

        return $this->bill()->participants()->whereKey($id)->first();
    }

    public function verifyName(): void
    {
        $key = 'gerbang:' . $this->uuid . '|' . request()->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $detik = RateLimiter::availableIn($key);
            $this->addError('inputName', "Kebanyakan nebak. Tunggu {$detik} detik lagi.");

            return;
        }

        $this->validate([
            'inputName' => ['required', 'string', 'max:30', 'alpha:ascii'],
        ], [
            'inputName.required' => 'Isi dulu namanya.',
            'inputName.alpha'    => 'Nama cuma boleh diisi huruf doang, tanpa spasi, angka, atau simbol.',
            'inputName.max'      => 'Nama kepanjangan. Maksimal 30 huruf.',
        ]);

        $participant = $this->bill()->participants()
            ->where('name', strtolower($this->inputName))
            ->first();

        if (! $participant) {
            RateLimiter::hit($key, 60);
            $this->addError('inputName', 'Nama lu gak terdaftar di patungan ini. Cek typo atau tanya yang nalangin.');

            return;
        }

        session()->put("unlocked_bill_{$this->uuid}", $participant->id);
        $this->reset('inputName');
    }

    public function keluar(): void
    {
        session()->forget("unlocked_bill_{$this->uuid}");
        $this->reset(['inputName', 'inputWa', 'capBaru']);
    }

    public function saveWa(): void
    {
        $participant = $this->participant();

        if (! $participant || filled($participant->whatsapp_number)) {
            return;
        }

        $this->validate([
            'inputWa' => ['required', 'regex:/^[0-9+\-\s()]{8,20}$/'],
        ], [
            'inputWa.required' => 'Isi nomor WA-nya dulu.',
            'inputWa.regex'    => 'Nomor WA nggak valid. Contoh: 081234567890',
        ]);

        $participant->update(['whatsapp_number' => $this->inputWa]);
        $this->reset('inputWa');
    }

    /** Self-claim: centang atau batal centang satu menu untuk partisipan yang sedang terbuka. */
    public function toggleItemClaim(int $itemId): void
    {
        $this->resetErrorBag('claim');

        $participant = $this->participant();

        if (! $participant) {
            return;
        }

        $bill = $this->bill();

        if (! $bill->canParticipantsClaim()) {
            $this->addError('claim', 'Pilihan menu sudah dikunci oleh pembuat patungan.');

            return;
        }

        if ($participant->status !== 'unpaid') {
            $this->addError('claim', 'Tagihan lo udah dikonfirmasi, pilihan menu nggak bisa diubah lagi.');

            return;
        }

        // findOrFail lewat relasi: menu dari patungan lain otomatis ditolak.
        $item = $bill->items()->findOrFail($itemId);
        $item->participants()->toggle($participant->id);
    }

    public function confirmPaid(): void
    {
        $participant = $this->participant();

        if (! $participant || $participant->status !== 'unpaid') {
            return;
        }

        $bill = $this->bill();
        $hitung = app(SplitBillCalculator::class)->calculateForParticipant($bill, $participant);

        // Belum mencentang menu apa pun = tagihan Rp 0, belum ada yang perlu dikonfirmasi.
        if ($hitung['grand_total'] <= 0) {
            $this->addError('claim', 'Lu belum milih menu apa pun, jadi belum ada yang perlu dibayar.');

            return;
        }

        $participant->update(['status' => 'pending_verification']);
        $this->capBaru = true;
    }

    public function render()
    {
        $bill = $this->bill();
        $participant = $this->participant();

        if (! $participant) {
            return view('livewire.public.bill-portal', [
                'bill'        => $bill,
                'participant' => null,
            ]);
        }

        $bill->load('items.participants');
        $participant->setRelation('bill', $bill);

        $calc = app(SplitBillCalculator::class);

        return view('livewire.public.bill-portal', [
            'bill'        => $bill,
            'participant' => $participant,
            'hitung'      => $calc->calculateForParticipant($bill, $participant),
            'mood'        => $participant->mood(),
            'hariTelat'   => $participant->hariTelat(),
            'claimMode'   => $bill->canParticipantsClaim() && $participant->status === 'unpaid',
            'unclaimed'   => $bill->is_self_claim ? $calc->getUnclaimedItems($bill) : collect(),
        ]);
    }
}

<?php

namespace App\Livewire\Bills;

use App\Models\Bill;
use App\Models\Participant;
use App\Services\PesanTagihan;
use App\Services\SplitBillCalculator;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Detail patungan')]
class BillDetailManager extends Component
{
    public Bill $bill;

    public function mount(Bill $bill): void
    {
        $this->authorize('view', $bill);
        $this->bill = $bill;
    }

    public function markPaid(int $participantId): void
    {
        $this->authorize('update', $this->bill);

        $this->bill->participants()->findOrFail($participantId)->update(['status' => 'paid']);
    }

    public function markUnpaid(int $participantId): void
    {
        $this->authorize('update', $this->bill);

        $this->bill->participants()->findOrFail($participantId)->update(['status' => 'unpaid']);
    }

    public function toggleNagih(): void
    {
        $this->authorize('update', $this->bill);

        $this->bill->update(['is_nagih_active' => ! $this->bill->is_nagih_active]);
    }

    /** Kunci / buka kunci pilihan menu (mode self-claim). */
    public function toggleLock(): void
    {
        $this->authorize('update', $this->bill);

        $this->bill->update([
            'is_locked' => ! $this->bill->is_locked,
        ]);
    }

    public function deleteBill()
    {
        $this->authorize('delete', $this->bill);

        $this->bill->delete();
        session()->flash('pesan', 'Patungan dihapus.');

        return $this->redirectRoute('bills.index');
    }

    protected function qrSvg(string $url): string
    {
        try {
            $options = new QROptions([
                'outputType'   => QROutputInterface::MARKUP_SVG,
                'outputBase64' => false,
                'eccLevel'     => EccLevel::M,
                'addQuietzone' => true,
            ]);

            return (new QRCode($options))->render($url);
        } catch (\Throwable) {
            return '';
        }
    }

    protected function waLink(Participant $p, int $total): string
    {
        $teks = PesanTagihan::susun(
            nama: ucfirst($p->name),
            acara: $this->bill->title,
            nominal: $total,
            ke: $p->tingkatNagih(),
            link: $this->bill->publicUrl(),
            otomatis: false,
        );

        // Tanpa nomor WA, wa.me tetap kebuka dan tinggal pilih kontak.
        $base = $p->whatsapp_number ? "https://wa.me/{$p->whatsapp_number}" : 'https://wa.me/';

        return $base . '?text=' . rawurlencode($teks);
    }

    public function render()
    {
        $bill = $this->bill->load('items.participants', 'participants.bill');
        $calc = app(SplitBillCalculator::class);

        $rows = $bill->participants->sortBy('name')->map(function (Participant $p) use ($bill, $calc) {
            $hitung = $calc->calculateForParticipant($bill, $p);
            $total = (int) $hitung['grand_total'];

            return [
                'p'     => $p,
                'total' => $total,
                'wa'    => $this->waLink($p, $total),
                'menu'  => count($hitung['items']),
            ];
        })->values();

        $url = $bill->publicUrl();

        return view('livewire.bills.bill-detail-manager', [
            'rows'      => $rows,
            'url'       => $url,
            'qr'        => $this->qrSvg($url),
            'unclaimed' => $calc->getUnclaimedItems($bill),
        ]);
    }
}

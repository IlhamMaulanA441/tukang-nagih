<?php

namespace App\Livewire\Bills;

use App\Models\Bill;
use App\Services\ReceiptScannerService;
use App\Services\SplitBillCalculator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

#[Title('Form patungan')]
class CreateBillForm extends Component
{
    use WithFileUploads;

    public ?Bill $bill = null;

    public string $title = '';
    public string $paymentInfo = '';
    public $qris = null;
    public ?string $existingQris = null;

    // AI Receipt Scanner
    public $receiptPhoto = null;
    public ?string $existingReceipt = null;
    public ?string $scanError = null;
    public ?string $scanInfo = null;

    public $taxAmount = 0;
    public $serviceAmount = 0;
    public $discountAmount = 0;

    public string $dueAt = '';
    public bool $isNagihActive = true;
    public bool $isSelfClaim = true;

    /** @var array<int, array{key: string, id: int|null, name: string, wa: string}> */
    public array $participants = [];

    /** @var array<int, array{key: string, id: int|null, name: string, price: mixed, eaters: array<int, string>}> */
    public array $items = [];

    public function mount(?Bill $bill = null): void
    {
        if ($bill && $bill->exists) {
            $this->authorize('update', $bill);
            $this->bill = $bill;
            $this->fillFromBill($bill);

            return;
        }

        $this->dueAt = now()->addMinutes(5)->format('Y-m-d\TH:i');
        $this->addParticipant();
        $this->addItem();
    }

    protected function fillFromBill(Bill $bill): void
    {
        $bill->load('participants', 'items.participants');

        $this->title           = $bill->title;
        $this->paymentInfo     = $bill->payment_info;
        $this->existingQris    = $bill->qris_image_path;
        $this->existingReceipt = $bill->receipt_image_path;
        $this->taxAmount       = $bill->tax_amount;
        $this->serviceAmount   = $bill->service_amount;
        $this->discountAmount  = $bill->discount_amount;
        $this->dueAt           = $bill->due_at->format('Y-m-d\TH:i');
        $this->isNagihActive   = $bill->is_nagih_active;
        $this->isSelfClaim     = $bill->is_self_claim;

        $keyById = [];
        foreach ($bill->participants as $p) {
            $key = Str::random(6);
            $keyById[$p->id] = $key;
            $this->participants[] = [
                'key'  => $key,
                'id'   => $p->id,
                'name' => $p->name,
                'wa'   => (string) $p->whatsapp_number,
            ];
        }

        foreach ($bill->items as $item) {
            $this->items[] = [
                'key'    => Str::random(6),
                'id'     => $item->id,
                'name'   => $item->name,
                'price'  => $item->price,
                'eaters' => $item->participants->map(fn ($p) => $keyById[$p->id])->values()->all(),
            ];
        }
    }

    /**
     * Dipanggil otomatis setelah foto struk selesai terunggah.
     * Kalau AI gagal, input manual Host tidak disentuh dan muncul pesan ramah.
     */
    public function updatedReceiptPhoto(): void
    {
        $this->scanError = null;
        $this->scanInfo = null;
        $this->resetErrorBag('receiptPhoto');

        try {
            $this->validateOnly('receiptPhoto', [
                'receiptPhoto' => ['required', 'image', 'max:8192'],
            ]);
        } catch (ValidationException $e) {
            $this->receiptPhoto = null;

            throw $e;
        }

        try {
            $hasil = app(ReceiptScannerService::class)->scan($this->receiptPhoto);
        } catch (RuntimeException $e) {
            $this->scanError = $e->getMessage();

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->scanError = 'AI-nya lagi bermasalah. Isi manual dulu, atau coba foto ulang.';

            return;
        }

        if (empty($hasil['items'])) {
            $this->scanError = 'AI nggak nemu daftar menu di foto ini. Coba foto yang lebih terang dan lurus, atau isi manual.';

            return;
        }

        if (trim($this->title) === '' && filled($hasil['merchant_name'])) {
            $this->title = $hasil['merchant_name'];
        }

        $this->items = collect($hasil['items'])->map(fn ($item) => [
            'key'    => Str::random(6),
            'id'     => null,
            'name'   => $item['name'],
            'price'  => $item['price'],
            'eaters' => [],
        ])->all();

        $this->taxAmount      = $hasil['tax_amount'];
        $this->serviceAmount  = $hasil['service_amount'];
        $this->discountAmount = $hasil['discount_amount'];

        $this->scanInfo = count($this->items) . ' menu kebaca. Cek lagi angkanya sebelum disimpan, terutama kalau struknya buram.';
    }

    public function addParticipant(): void
    {
        $this->participants[] = ['key' => Str::random(6), 'id' => null, 'name' => '', 'wa' => ''];
    }

    public function removeParticipant(int $index): void
    {
        $key = $this->participants[$index]['key'] ?? null;

        if ($key === null) {
            return;
        }

        array_splice($this->participants, $index, 1);

        foreach ($this->items as $i => $item) {
            $this->items[$i]['eaters'] = array_values(array_diff($item['eaters'], [$key]));
        }
    }

    public function addItem(): void
    {
        $this->items[] = ['key' => Str::random(6), 'id' => null, 'name' => '', 'price' => '', 'eaters' => []];
    }

    public function removeItem(int $index): void
    {
        array_splice($this->items, $index, 1);
    }

    #[Computed]
    public function preview(): array
    {
        $calc  = app(SplitBillCalculator::class);
        $items = collect($this->items)->map(fn ($i) => [
            'name'   => $i['name'],
            'price'  => (float) ($i['price'] ?: 0),
            'eaters' => $i['eaters'] ?? [],
        ])->all();

        $extra = (float) ($this->taxAmount ?: 0)
            + (float) ($this->serviceAmount ?: 0)
            - (float) ($this->discountAmount ?: 0);

        return collect($this->participants)->map(fn ($p) => [
            'name'  => $p['name'] !== '' ? ucfirst(strtolower($p['name'])) : '(belum diisi)',
            'total' => $calc->compute($items, $extra, $p['key'])['grand_total'],
        ])->all();
    }

    protected function rules(): array
    {
        return [
            'title'                  => ['required', 'string', 'max:100'],
            'paymentInfo'            => ['required', 'string', 'max:1000'],
            'qris'                   => ['nullable', 'image', 'max:2048'],
            'receiptPhoto'           => ['nullable', 'image', 'max:8192'],
            'taxAmount'              => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'serviceAmount'          => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'discountAmount'         => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'dueAt'                  => ['required', 'date'],
            'participants'           => ['required', 'array', 'min:1'],
            'participants.*.name'    => ['required', 'string', 'max:30', 'alpha:ascii'],
            'participants.*.wa'      => ['nullable', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.name'           => ['required', 'string', 'max:100'],
            'items.*.price'          => ['required', 'numeric', 'min:0', 'max:999999999'],
            // Mode self-claim: teman yang mencentang sendiri, Host tidak wajib mengisi siapa makan apa.
            'items.*.eaters'         => $this->isSelfClaim ? ['nullable', 'array'] : ['required', 'array', 'min:1'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required'                      => ':attribute wajib diisi.',
            'numeric'                       => ':attribute harus angka.',
            'image'                         => 'File harus berupa gambar.',
            'qris.max'                      => 'Gambar QRIS maksimal 2 MB.',
            'receiptPhoto.max'              => 'Foto struk maksimal 8 MB.',
            'participants.required'         => 'Tambahin minimal satu teman.',
            'participants.*.name.alpha'     => 'Nama teman cuma boleh huruf a-z, tanpa spasi, angka, atau simbol. Temen ngetik nama ini sendiri di gerbang.',
            'participants.*.wa.regex'       => 'Nomor WA nggak valid. Contoh: 081234567890',
            'items.required'                => 'Tambahin minimal satu menu.',
            'items.*.eaters.required'       => 'Menu ini belum dicentang siapa yang makan.',
            'items.*.eaters.min'            => 'Menu ini belum dicentang siapa yang makan.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'title'               => 'Judul acara',
            'paymentInfo'         => 'Info pembayaran',
            'receiptPhoto'        => 'Foto struk',
            'taxAmount'           => 'Pajak',
            'serviceAmount'       => 'Service charge',
            'discountAmount'      => 'Diskon',
            'dueAt'               => 'Tenggat bayar',
            'participants.*.name' => 'Nama teman',
            'participants.*.wa'   => 'Nomor WA',
            'items.*.name'        => 'Nama menu',
            'items.*.price'       => 'Harga menu',
        ];
    }

    public function save()
    {
        if ($this->bill) {
            $this->authorize('update', $this->bill);
        }

        $this->validate();

        // Nama teman harus unik (tanpa peduli besar kecil huruf) dalam satu patungan.
        $seen = [];
        foreach ($this->participants as $i => $p) {
            $lower = strtolower($p['name']);

            if (isset($seen[$lower])) {
                $this->addError("participants.{$i}.name", 'Nama ini dobel di daftar. Bedain dulu, misal tambah huruf.');

                return;
            }

            $seen[$lower] = true;
        }

        $bill = null;

        try {
            DB::transaction(function () use (&$bill) {
                $data = [
                    'title'           => $this->title,
                    'payment_info'    => $this->paymentInfo,
                    'tax_amount'      => (float) ($this->taxAmount ?: 0),
                    'service_amount'  => (float) ($this->serviceAmount ?: 0),
                    'discount_amount' => (float) ($this->discountAmount ?: 0),
                    'due_at'          => $this->dueAt,
                    'is_nagih_active' => $this->isNagihActive,
                    'is_self_claim'   => $this->isSelfClaim,
                ];

                if ($this->qris) {
                    if ($this->bill?->qris_image_path) {
                        Storage::disk('public')->delete($this->bill->qris_image_path);
                    }

                    $data['qris_image_path'] = $this->qris->store('qris', 'public');
                }

                if ($this->receiptPhoto) {
                    // Simpan versi yang sudah dikecilkan (~200 KB) supaya portal teman ringan dibuka.
                    $foto = app(ReceiptScannerService::class)->optimize($this->receiptPhoto);
                    $path = 'receipts/' . Str::uuid() . '.' . $foto['extension'];
                    Storage::disk('public')->put($path, $foto['binary']);

                    if ($this->bill?->receipt_image_path) {
                        Storage::disk('public')->delete($this->bill->receipt_image_path);
                    }

                    $data['receipt_image_path'] = $path;
                }

                if ($this->bill) {
                    $this->bill->update($data);
                    $bill = $this->bill;
                } else {
                    $bill = auth()->user()->bills()->create($data);
                }

                // Sinkronisasi teman: pertahankan yang lama (status & riwayat nagih ikut terjaga).
                $keepIds = [];
                $idByKey = [];

                foreach ($this->participants as $p) {
                    $attrs = [
                        'name'            => $p['name'],
                        'whatsapp_number' => filled($p['wa'] ?? null) ? $p['wa'] : null,
                    ];

                    $existing = ! empty($p['id']) ? $bill->participants()->find($p['id']) : null;

                    if ($existing) {
                        $existing->update($attrs);
                        $participant = $existing;
                    } else {
                        $participant = $bill->participants()->create($attrs);
                    }

                    $keepIds[] = $participant->id;
                    $idByKey[$p['key']] = $participant->id;
                }

                $bill->participants()->whereNotIn('id', $keepIds)->delete();

                // Menu disinkronkan per baris. Menu lama dipertahankan (id sama) supaya
                // pilihan yang sudah dicentang teman di mode self-claim tidak hilang saat Host mengedit.
                $keepItemIds = [];

                foreach ($this->items as $it) {
                    $attrs = [
                        'name'  => $it['name'],
                        'price' => (float) $it['price'],
                        'qty'   => 1,
                    ];

                    $existingItem = ! empty($it['id']) ? $bill->items()->find($it['id']) : null;

                    if ($existingItem) {
                        $existingItem->update($attrs);
                        $item = $existingItem;
                    } else {
                        $item = $bill->items()->create($attrs);
                    }

                    $keepItemIds[] = $item->id;

                    // Mode self-claim: pilihan teman pada menu lama dibiarkan. Selain itu ikuti form Host.
                    if (! $this->isSelfClaim || ! $existingItem) {
                        $item->participants()->sync(
                            collect($it['eaters'] ?? [])->map(fn ($k) => $idByKey[$k] ?? null)->filter()->values()->all()
                        );
                    }
                }

                $bill->items()->whereNotIn('id', $keepItemIds)->delete();
            });
        } catch (UniqueConstraintViolationException) {
            $this->addError('participants', 'Ada nama teman yang bentrok. Coba ubah satu per satu.');

            return;
        }

        session()->flash('pesan', 'Tersimpan. Link dan QR-nya udah siap dibagiin.');

        return $this->redirectRoute('bills.show', ['bill' => $bill->id]);
    }

    public function render()
    {
        return view('livewire.bills.create-bill-form');
    }
}

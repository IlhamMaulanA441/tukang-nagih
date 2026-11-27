<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Notifications\Notifiable;

class Participant extends Model
{
    use Notifiable;

    protected $fillable = [
        'bill_id',
        'name',
        'whatsapp_number',
        'status',
        'reminder_count',
        'last_reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'last_reminded_at' => 'datetime',
        ];
    }

    /** Nama selalu disimpan huruf kecil. */
    protected function name(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => strtolower(trim((string) $value)),
        );
    }

    /** Nomor WA dinormalisasi ke format 628xxxxxxxxxx (tanpa plus). */
    protected function whatsappNumber(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                if (blank($value)) {
                    return null;
                }

                $clean = preg_replace('/[^0-9]/', '', $value);

                if (str_starts_with($clean, '0')) {
                    return '62' . substr($clean, 1);
                }

                if (str_starts_with($clean, '8')) {
                    return '62' . $clean;
                }

                return $clean;
            }
        );
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(BillItem::class, 'bill_item_participant');
    }

    /** Sudah lewat tenggat berapa hari penuh (0 kalau belum lewat). */
    public function hariTelat(): int
    {
        if ($this->bill->due_at->isFuture()) {
            return 0;
        }

        return (int) $this->bill->due_at->diffInDays(now(), true);
    }

    /** Tingkat nada nagih: 1 ramah, 2 nyindir, 3 tegas. Selaras dengan pesan WA bertingkat. */
    public function tingkatNagih(): int
    {
        return min(3, $this->hariTelat() + 1);
    }

    /** Watak halaman tagihan (lihat PROJECT_SPEC Section 5.4). */
    public function mood(): string
    {
        if ($this->status === 'paid') {
            return 'lunas';
        }

        if ($this->status === 'pending_verification') {
            return 'dicek';
        }

        if ($this->bill->due_at->isFuture()) {
            return 'santai';
        }

        return match ($this->tingkatNagih()) {
            1       => 'ramah',
            2       => 'nyindir',
            default => 'tegas',
        };
    }
}

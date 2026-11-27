<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Bill extends Model
{
    protected $fillable = [
        'user_id',
        'uuid',
        'title',
        'payment_info',
        'qris_image_path',
        'receipt_image_path',
        'tax_amount',
        'service_amount',
        'discount_amount',
        'due_at',
        'is_nagih_active',
        'is_self_claim',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'tax_amount'      => 'float',
            'service_amount'  => 'float',
            'discount_amount' => 'float',
            'due_at'          => 'datetime',
            'is_nagih_active' => 'boolean',
            'is_self_claim'   => 'boolean',
            'is_locked'       => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Bill $bill) {
            $bill->uuid ??= (string) Str::uuid();
        });

        static::deleting(function (Bill $bill) {
            foreach ([$bill->qris_image_path, $bill->receipt_image_path] as $path) {
                if ($path) {
                    Storage::disk('public')->delete($path);
                }
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillItem::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /** Pajak + service - diskon. */
    public function netExtra(): float
    {
        return ($this->tax_amount + $this->service_amount) - $this->discount_amount;
    }

    /** Teman boleh mencentang menu sendiri di /s/{uuid}? */
    public function canParticipantsClaim(): bool
    {
        return $this->is_self_claim && ! $this->is_locked;
    }

    public function publicUrl(): string
    {
        return route('public.bill', ['uuid' => $this->uuid]);
    }

    public function qrisUrl(): ?string
    {
        return $this->qris_image_path
            ? Storage::disk('public')->url($this->qris_image_path)
            : null;
    }

    public function receiptUrl(): ?string
    {
        return $this->receipt_image_path
            ? Storage::disk('public')->url($this->receipt_image_path)
            : null;
    }
}

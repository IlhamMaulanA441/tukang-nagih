<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BillItem extends Model
{
    protected $fillable = ['bill_id', 'name', 'price', 'qty'];

    protected function casts(): array
    {
        return [
            'price' => 'float',
        ];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Participant::class, 'bill_item_participant');
    }
}

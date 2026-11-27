<?php

namespace App\Livewire\Bills;

use App\Models\Bill;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Patungan')]
class Index extends Component
{
    public function render()
    {
        $bills = Bill::where('user_id', auth()->id())
            ->withCount([
                'participants',
                'participants as unpaid_count'  => fn ($q) => $q->where('status', 'unpaid'),
                'participants as pending_count' => fn ($q) => $q->where('status', 'pending_verification'),
                'participants as paid_count'    => fn ($q) => $q->where('status', 'paid'),
            ])
            ->latest()
            ->get();

        return view('livewire.bills.index', ['bills' => $bills]);
    }
}

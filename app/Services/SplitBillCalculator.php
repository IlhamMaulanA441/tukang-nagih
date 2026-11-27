<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Participant;
use Illuminate\Support\Collection;

class SplitBillCalculator
{
    /**
     * Hitung tagihan satu orang dari data mentah (dipakai juga untuk preview di form).
     *
     * Rasio pajak/service dihitung terhadap TOTAL SEMUA MENU di struk, termasuk menu yang
     * belum diklaim siapa pun. Dengan begitu, porsi pajak seseorang sudah benar sejak ia
     * mencentang menunya (tidak melonjak saat teman lain baru mengklaim belakangan).
     *
     * @param array<int, array{name?: string, price: float|int|string, eaters?: array<int, int|string>}> $items
     * @param float $netExtra pajak + service - diskon
     * @param int|string $who id/key partisipan
     */
    public function compute(array $items, float $netExtra, int|string $who): array
    {
        $who = (string) $who;

        $totalAllItems = 0.0;
        foreach ($items as $item) {
            $totalAllItems += (float) $item['price'];
        }

        $userSubtotal = 0.0;
        $userItems = [];

        foreach ($items as $item) {
            $eaters = array_map('strval', $item['eaters'] ?? []);

            if (count($eaters) === 0 || ! in_array($who, $eaters, true)) {
                continue;
            }

            $price = (float) $item['price'];
            $splitPrice = $price / count($eaters);
            $userSubtotal += $splitPrice;

            $userItems[] = [
                'name'           => $item['name'] ?? '',
                'original_price' => $price,
                'shared_with'    => count($eaters),
                'user_price'     => round($splitPrice),
            ];
        }

        $ratio = $totalAllItems > 0 ? ($userSubtotal / $totalAllItems) : 0;
        $userExtraCost = $netExtra * $ratio;
        $grandTotal = max(0, round($userSubtotal + $userExtraCost));

        return [
            'items'       => $userItems,
            'subtotal'    => round($userSubtotal),
            'extra_cost'  => round($userExtraCost),
            'grand_total' => $grandTotal,
        ];
    }

    public function calculateForParticipant(Bill $bill, Participant $participant): array
    {
        $bill->loadMissing('items.participants');

        $items = $bill->items->map(fn ($item) => [
            'name'   => $item->name,
            'price'  => $item->price,
            'eaters' => $item->participants->pluck('id')->all(),
        ])->all();

        return $this->compute($items, $bill->netExtra(), $participant->id);
    }

    /** Menu Belum Bertuan: item yang belum dicentang siapa pun. */
    public function getUnclaimedItems(Bill $bill): Collection
    {
        $bill->loadMissing('items.participants');

        return $bill->items->filter(fn ($item) => $item->participants->isEmpty())->values();
    }
}

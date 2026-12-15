<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place items.stock changes. Every change is SQL `stock = stock ± qty`
 * inside a transaction, so the record and the stock level can never drift apart.
 */
class StockService
{
    public function recordIn(User $user, array $data): StockIn
    {
        return DB::transaction(function () use ($user, $data) {
            $stockIn = new StockIn($data);
            $stockIn->user()->associate($user);
            $stockIn->save();

            Item::whereKey($stockIn->item_id)->increment('stock', $stockIn->qty);

            return $stockIn;
        });
    }

    public function recordOut(User $user, array $data): StockOut
    {
        return DB::transaction(function () use ($user, $data) {
            $stockOut = new StockOut($data);
            $stockOut->user()->associate($user);

            $this->take($stockOut->item_id, $stockOut->qty, 'qty');
            $stockOut->save();

            return $stockOut;
        });
    }

    /** Undo a stock in; refused if those units were already used. */
    public function deleteIn(StockIn $stockIn): void
    {
        DB::transaction(function () use ($stockIn) {
            $this->take($stockIn->item_id, $stockIn->qty, 'stock');
            $stockIn->delete();
        });
    }

    public function deleteOut(StockOut $stockOut): void
    {
        DB::transaction(function () use ($stockOut) {
            Item::whereKey($stockOut->item_id)->increment('stock', $stockOut->qty);
            $stockOut->delete();
        });
    }

    /** Check and subtract in one statement, so two concurrent requests can't both take the last units. */
    private function take(int $itemId, string $qty, string $errorKey): void
    {
        $updated = Item::whereKey($itemId)->where('stock', '>=', $qty)->decrement('stock', $qty);

        if ($updated === 0) {
            $item = Item::findOrFail($itemId);

            throw ValidationException::withMessages([
                $errorKey => "Only {$item->stock} {$item->unit} of {$item->name} left, so {$qty} {$item->unit} cannot be taken out.",
            ]);
        }
    }
}

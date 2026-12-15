<?php

namespace App\Models;

use Database\Factories\StockOutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// user_id is not fillable: controllers set it from the logged-in user.
#[Fillable(['item_id', 'qty', 'date', 'note'])]
class StockOut extends Model
{
    /** @use HasFactory<StockOutFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'date' => 'date',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['medicine_id', 'user_id', 'operator_name', 'type', 'stock_before', 'stock_after', 'reason'])]
class MedicineStockAdjustment extends Model
{
    public const RESTOCK = 'restock';

    public const CORRECTION = 'correction';

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}

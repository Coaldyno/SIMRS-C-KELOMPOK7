<?php

namespace App\Models;

use Database\Factories\PrescriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'prescription_number',
    'registration_id',
    'medical_record_id',
    'pharmacist_id',
    'status',
    'review_patient',
    'review_drug',
    'review_dose',
    'pharmacy_notes',
    'dispensed_at',
])]
class Prescription extends Model
{
    /** @use HasFactory<PrescriptionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'review_patient' => 'boolean',
            'review_drug' => 'boolean',
            'review_dose' => 'boolean',
            'dispensed_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function pharmacist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pharmacist_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    public static function generatePrescriptionNumber(string $date): string
    {
        $compactDate = str_replace('-', '', $date);
        $prefix = "RSP-{$compactDate}-";

        $last = static::query()
            ->where('prescription_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('prescription_number');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $seq = ((int) $matches[1]) + 1;
        }

        return sprintf('%s%04d', $prefix, $seq);
    }

    public function totalAmount(): float
    {
        return (float) $this->items->sum('subtotal');
    }
}

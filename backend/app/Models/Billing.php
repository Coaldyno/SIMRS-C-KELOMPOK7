<?php

namespace App\Models;

use Database\Factories\BillingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invoice_number',
    'registration_id',
    'cashier_id',
    'payment_type',
    'registration_fee',
    'consultation_fee',
    'medicine_total',
    'grand_total',
    'payment_method',
    'paid_amount',
    'change_amount',
    'sep_verified',
    'icd10_verified',
    'resume_verified',
    'claim_notes',
    'status',
    'paid_at',
])]
class Billing extends Model
{
    /** @use HasFactory<BillingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'registration_fee' => 'decimal:2',
            'consultation_fee' => 'decimal:2',
            'medicine_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'sep_verified' => 'boolean',
            'icd10_verified' => 'boolean',
            'resume_verified' => 'boolean',
            'paid_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public static function generateInvoiceNumber(string $date): string
    {
        $compactDate = str_replace('-', '', $date);
        $prefix = "INV-{$compactDate}-";

        $last = static::query()
            ->where('invoice_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('invoice_number');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $seq = ((int) $matches[1]) + 1;
        }

        return sprintf('%s%04d', $prefix, $seq);
    }

    public static function syncFromRegistration(Registration $registration): self
    {
        $registration->loadMissing(['polyclinic', 'doctor', 'prescriptions.items', 'billing']);

        $regFee = (float) ($registration->polyclinic->registration_fee ?? 0);
        $consultFee = (float) ($registration->doctor->consultation_fee ?? 0);
        $medTotal = (float) $registration->prescriptions->sum(
            fn (Prescription $prescription) => (float) $prescription->items->sum('subtotal')
        );

        $grandTotal = $regFee + $consultFee + $medTotal;
        $dateStr = $registration->registration_date
            ? $registration->registration_date->format('Y-m-d')
            : now()->toDateString();

        $billing = $registration->billing;
        if (! $billing) {
            return static::create([
                'invoice_number' => static::generateInvoiceNumber($dateStr),
                'registration_id' => $registration->id,
                'payment_type' => $registration->payment_type,
                'registration_fee' => $regFee,
                'consultation_fee' => $consultFee,
                'medicine_total' => $medTotal,
                'grand_total' => $grandTotal,
                'status' => 'belum_selesai',
            ]);
        }

        if ($billing->status === 'belum_selesai') {
            $billing->update([
                'payment_type' => $registration->payment_type,
                'registration_fee' => $regFee,
                'consultation_fee' => $consultFee,
                'medicine_total' => $medTotal,
                'grand_total' => $grandTotal,
            ]);
        }

        return $billing->fresh();
    }
}

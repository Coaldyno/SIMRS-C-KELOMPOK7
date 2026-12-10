<?php

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'registration_number',
    'registration_date',
    'queue_number',
    'queue_code',
    'patient_id',
    'polyclinic_id',
    'doctor_id',
    'registered_by',
    'registration_channel',
    'payment_type',
    'guarantor_notes',
    'referral_number',
    'sep_number',
    'fingerprint_verified',
    'registration_fee_paid',
    'complaint_initial',
    'status',
    'called_at',
    'completed_at',
])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'registration_date' => 'date',
            'queue_number' => 'integer',
            'fingerprint_verified' => 'boolean',
            'registration_fee_paid' => 'boolean',
            'called_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class);
    }

    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class)->latestOfMany();
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class)->orderBy('id');
    }

    public function billing(): HasOne
    {
        return $this->hasOne(Billing::class);
    }

    /**
     * @return array{queue_number: int, queue_code: string}
     */
    public static function generateNextQueue(Polyclinic $polyclinic, string $date): array
    {
        $maxQueue = (int) static::query()
            ->whereDate('registration_date', $date)
            ->where('polyclinic_id', $polyclinic->id)
            ->max('queue_number');

        $next = $maxQueue + 1;

        return [
            'queue_number' => $next,
            'queue_code' => sprintf('%s-%03d', strtoupper($polyclinic->queue_prefix), $next),
        ];
    }

    public static function generateRegistrationNumber(string $date): string
    {
        $compactDate = str_replace('-', '', $date);
        $prefix = "REG-{$compactDate}-";

        $last = static::query()
            ->where('registration_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('registration_number');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $seq = ((int) $matches[1]) + 1;
        }

        return sprintf('%s%04d', $prefix, $seq);
    }

    public static function generateSepNumber(string $date): string
    {
        $monthYear = date('my', strtotime($date));
        $prefix = "0123R001{$monthYear}V";

        $last = static::query()
            ->where('sep_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('sep_number');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $seq = ((int) $matches[1]) + 1;
        }

        return sprintf('%s%06d', $prefix, $seq);
    }

    public function isReadyForBilling(): bool
    {
        if ($this->status !== 'selesai') {
            return false;
        }

        $prescriptions = $this->relationLoaded('prescriptions')
            ? $this->prescriptions
            : $this->prescriptions()->get();

        if ($prescriptions->contains(fn (Prescription $p) => $p->status !== 'diserahkan')) {
            return false;
        }

        return true;
    }

    public function careStageLabel(): string
    {
        if ($this->status === 'batal') {
            return 'Dibatalkan';
        }

        if ($this->status === 'menunggu') {
            return 'Menunggu di Poli';
        }

        if ($this->status === 'diperiksa') {
            return 'Skrining / Pemeriksaan Poli';
        }

        $prescriptions = $this->relationLoaded('prescriptions')
            ? $this->prescriptions
            : $this->prescriptions()->get();

        if ($prescriptions->contains(fn (Prescription $p) => $p->status !== 'diserahkan')) {
            return 'Antrean Depo Farmasi';
        }

        if ($this->billing && in_array($this->billing->status, ['lunas', 'klaim_terverifikasi'], true)) {
            return 'Selesai / Pasien Pulang';
        }

        return $this->payment_type === 'bpjs'
            ? 'Menunggu Verifikasi Klaim JKN'
            : 'Menunggu Pembayaran Kasir';
    }
}

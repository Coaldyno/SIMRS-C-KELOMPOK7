<?php

namespace App\Models;

use Database\Factories\MedicalRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'registration_id',
    'patient_id',
    'doctor_id',
    'nurse_id',
    'blood_pressure',
    'temperature',
    'weight',
    'height',
    'pulse',
    'respiratory_rate',
    'nurse_notes',
    'ttv_recorded_at',
    'subjective',
    'objective',
    'icd10_code',
    'diagnosis_name',
    'assessment_notes',
    'plan',
    'follow_up_type',
    'follow_up_date',
    'control_letter_number',
    'referred_polyclinic_id',
    'diagnostic_notes',
    'has_prescription',
    'examined_at',
])]
class MedicalRecord extends Model
{
    /** @use HasFactory<MedicalRecordFactory> */
    use HasFactory;

    public const FOLLOW_UP_LABELS = [
        'selesai_layanan' => 'Selesai Layanan Rawat Jalan',
        'kontrol_ulang' => 'Perlu Kontrol Ulang (Surat Kontrol)',
        'rujuk_internal' => 'Rujuk Internal Antar Poliklinik',
        'penunjang_diagnostik' => 'Order Penunjang Diagnostik (Lab / Radiologi)',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:1',
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
            'pulse' => 'integer',
            'respiratory_rate' => 'integer',
            'ttv_recorded_at' => 'datetime',
            'follow_up_date' => 'date',
            'has_prescription' => 'boolean',
            'examined_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nurse_id');
    }

    public function referredPolyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class, 'referred_polyclinic_id');
    }

    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }

    public function followUpLabel(): string
    {
        return self::FOLLOW_UP_LABELS[$this->follow_up_type] ?? $this->follow_up_type;
    }
}

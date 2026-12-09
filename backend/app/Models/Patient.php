<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'rm_number',
    'nik',
    'kk_number',
    'bpjs_number',
    'name',
    'gender',
    'birth_place',
    'birth_date',
    'blood_type',
    'phone',
    'address',
    'allergies',
])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function ageLabel(): string
    {
        if (! $this->birth_date) {
            return '-';
        }

        $years = Carbon::parse($this->birth_date)->age;

        return "{$years} thn";
    }

    public static function generateNextRmNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "RM-{$year}-";

        $lastRm = static::query()
            ->where('rm_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('rm_number');

        $nextSeq = 1;
        if ($lastRm && preg_match('/(\d+)$/', $lastRm, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return sprintf('%s%04d', $prefix, $nextSeq);
    }
}

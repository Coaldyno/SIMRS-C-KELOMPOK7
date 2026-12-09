<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientRegistrationModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_loket_can_register_new_patients_with_sequential_rm_numbers(): void
    {
        $this->seed(DatabaseSeeder::class);
        $loket = User::query()->where('username', 'loket')->firstOrFail();

        $firstResponse = $this->actingAs($loket)->post(route('patients.store'), [
            'nik' => '3578101010950011',
            'kk_number' => '3578100101150011',
            'name' => 'Fajar Nugroho',
            'gender' => 'L',
            'birth_place' => 'Surabaya',
            'birth_date' => '1995-10-10',
            'blood_type' => 'A',
            'phone' => '081233445566',
            'address' => 'Jl. Ngagel Jaya Selatan No. 12, Surabaya',
            'allergies' => 'Alergi Sulfa',
        ]);

        $firstPatient = Patient::query()->where('nik', '3578101010950011')->firstOrFail();
        $firstResponse->assertRedirect(route('patients.show', $firstPatient));
        $this->assertSame('RM-'.now()->format('Y').'-0006', $firstPatient->rm_number);

        $secondResponse = $this->actingAs($loket)->post(route('patients.store'), [
            'nik' => '3578102012980022',
            'name' => 'Intan Permatasari',
            'gender' => 'P',
            'birth_date' => '1998-12-20',
            'address' => 'Jl. Raya Darmo No. 55, Surabaya',
        ]);

        $secondPatient = Patient::query()->where('nik', '3578102012980022')->firstOrFail();
        $secondResponse->assertRedirect(route('patients.show', $secondPatient));
        $this->assertSame('RM-'.now()->format('Y').'-0007', $secondPatient->rm_number);
    }

    public function test_loket_rejects_invalid_or_duplicate_nik_on_patient_creation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $loket = User::query()->where('username', 'loket')->firstOrFail();
        $existing = Patient::query()->firstOrFail();

        $this->actingAs($loket)->post(route('patients.store'), [
            'nik' => '12345',
            'name' => 'NIK Pendek',
            'gender' => 'L',
            'birth_date' => '1990-01-01',
            'address' => 'Alamat Uji',
        ])->assertSessionHasErrors('nik');

        $this->actingAs($loket)->post(route('patients.store'), [
            'nik' => $existing->nik,
            'name' => 'Duplikat NIK',
            'gender' => 'L',
            'birth_date' => '1990-01-01',
            'address' => 'Alamat Uji',
        ])->assertSessionHasErrors('nik');
    }

    public function test_loket_can_search_and_update_patient_medical_record_biodata(): void
    {
        $this->seed(DatabaseSeeder::class);
        $loket = User::query()->where('username', 'loket')->firstOrFail();
        $patient = Patient::query()->where('rm_number', 'RM-2026-0001')->firstOrFail();

        $this->actingAs($loket)
            ->get(route('patients.index', ['q' => 'RM-2026-0001']))
            ->assertOk()
            ->assertSee($patient->name);

        $this->actingAs($loket)->put(route('patients.update', $patient), [
            'nik' => $patient->nik,
            'kk_number' => $patient->kk_number,
            'bpjs_number' => $patient->bpjs_number,
            'name' => $patient->name,
            'gender' => $patient->gender,
            'birth_place' => $patient->birth_place,
            'birth_date' => $patient->birth_date->format('Y-m-d'),
            'blood_type' => 'O',
            'phone' => '081299990000',
            'address' => 'Jl. Dharmawangsa Baru No. 99, Surabaya',
            'allergies' => 'Alergi Penisilin & Seafood',
        ])->assertRedirect(route('patients.show', $patient));

        $this->assertSame('081299990000', $patient->fresh()->phone);
        $this->assertSame('Alergi Penisilin & Seafood', $patient->fresh()->allergies);
    }

    public function test_bpjs_registration_requires_referral_and_fingerprint_and_generates_sep(): void
    {
        $this->seed(DatabaseSeeder::class);
        Registration::query()->delete();

        $loket = User::query()->where('username', 'loket')->firstOrFail();
        $patient = Patient::query()->whereNotNull('bpjs_number')->firstOrFail();
        $poli = Polyclinic::query()->where('code', 'POLI-JTG')->firstOrFail();
        $doctor = Doctor::query()->where('polyclinic_id', $poli->id)->firstOrFail();

        // Tanpa nomor rujukan harus ditolak validasi
        $this->actingAs($loket)->post(route('registrations.store'), [
            'patient_id' => $patient->id,
            'polyclinic_id' => $poli->id,
            'doctor_id' => $doctor->id,
            'payment_type' => 'bpjs',
            'fingerprint_verified' => '1',
        ])->assertSessionHasErrors('referral_number');

        // Tanpa verifikasi fingerprint harus ditolak
        $this->actingAs($loket)->post(route('registrations.store'), [
            'patient_id' => $patient->id,
            'polyclinic_id' => $poli->id,
            'doctor_id' => $doctor->id,
            'payment_type' => 'bpjs',
            'referral_number' => '130104011226P009911',
            'fingerprint_verified' => '0',
        ])->assertSessionHas('error');

        // Lengkap rujukan & fingerprint berhasil menerbitkan SEP dan antrean E-001
        $this->actingAs($loket)->post(route('registrations.store'), [
            'patient_id' => $patient->id,
            'polyclinic_id' => $poli->id,
            'doctor_id' => $doctor->id,
            'payment_type' => 'bpjs',
            'referral_number' => '130104011226P009911',
            'fingerprint_verified' => '1',
            'complaint_initial' => 'Nyeri dada kiri hilang timbul',
        ])->assertRedirect(route('registrations.index'));

        $reg = Registration::query()->where('patient_id', $patient->id)->firstOrFail();
        $this->assertSame('E-001', $reg->queue_code);
        $this->assertNotNull($reg->sep_number);
        $this->assertSame('menunggu', $reg->status);

        // Tiket cetak antrean pendaftaran dapat diakses petugas loket
        $this->actingAs($loket)
            ->get(route('registrations.print', $reg))
            ->assertOk()
            ->assertSee($reg->queue_code)
            ->assertSee($reg->sep_number);

        // Filter daftar antrean berdasarkan status & penjamin BPJS berjalan akurat
        $this->actingAs($loket)
            ->get(route('registrations.index', [
                'date' => now()->toDateString(),
                'status' => 'menunggu',
            ]))
            ->assertOk()
            ->assertSee($reg->registration_number);

        // Pembatalan antrean berstatus menunggu
        $this->actingAs($loket)
            ->patch(route('registrations.cancel', $reg))
            ->assertRedirect(route('registrations.index'));

        $this->assertSame('batal', $reg->fresh()->status);
    }
}

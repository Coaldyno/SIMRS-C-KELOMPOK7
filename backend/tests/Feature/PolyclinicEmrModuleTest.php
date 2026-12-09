<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolyclinicEmrModuleTest extends TestCase
{
    use RefreshDatabase;

    private function createWaitingRegistration(): Registration
    {
        $patient = Patient::query()->where('rm_number', 'RM-2026-0005')->firstOrFail();
        $poli = Polyclinic::query()->where('code', 'POLI-UMUM')->firstOrFail();
        $doctor = Doctor::query()->where('polyclinic_id', $poli->id)->firstOrFail();
        $today = now()->toDateString();
        $queue = Registration::generateNextQueue($poli, $today);

        return Registration::create([
            'registration_number' => Registration::generateRegistrationNumber($today),
            'registration_date' => $today,
            'queue_number' => $queue['queue_number'],
            'queue_code' => $queue['queue_code'],
            'patient_id' => $patient->id,
            'polyclinic_id' => $poli->id,
            'doctor_id' => $doctor->id,
            'registration_channel' => 'loket',
            'payment_type' => 'umum',
            'complaint_initial' => 'Pusing berputar dan mual',
            'status' => 'menunggu',
        ]);
    }

    public function test_nurse_can_call_patient_and_record_ttv_but_cannot_submit_doctor_soap(): void
    {
        $this->seed(DatabaseSeeder::class);
        $perawat = User::query()->where('username', 'perawat')->firstOrFail();
        $registration = $this->createWaitingRegistration();

        $this->actingAs($perawat)
            ->post(route('emr.call', $registration))
            ->assertRedirect(route('emr.examine', $registration));

        $this->assertSame('diperiksa', $registration->fresh()->status);
        $this->assertNotNull($registration->fresh()->called_at);

        // Format tensi salah ditolak validasi
        $this->actingAs($perawat)->post(route('emr.ttv.save', $registration), [
            'blood_pressure' => '120-80',
            'temperature' => 36.8,
            'weight' => 64.0,
        ])->assertSessionHasErrors('blood_pressure');

        // Format tensi benar disimpan sementara status tetap diperiksa
        $this->actingAs($perawat)->post(route('emr.ttv.save', $registration), [
            'blood_pressure' => '126/82',
            'temperature' => 36.8,
            'weight' => 64.0,
            'height' => 168.0,
            'pulse' => 80,
            'respiratory_rate' => 18,
            'nurse_notes' => 'Pasien kompos mentis, risiko jatuh rendah.',
        ])->assertRedirect(route('emr.examine', $registration));

        $this->assertSame('diperiksa', $registration->fresh()->status);
        $this->assertSame('126/82', $registration->fresh()->medicalRecord->blood_pressure);

        // Perawat tidak boleh memfinalisasi SOAP Dokter (403 Forbidden)
        $this->actingAs($perawat)->post(route('emr.soap.save', $registration), [
            'subjective' => 'Keluhan uji',
            'objective' => 'Objektif uji',
            'icd10_code' => 'K30',
            'plan' => 'Terapi uji',
            'follow_up_type' => 'selesai_layanan',
        ])->assertForbidden();
    }

    public function test_doctor_diagnostic_order_keeps_visit_in_progress_until_final_soap(): void
    {
        $this->seed(DatabaseSeeder::class);
        $dokter = User::query()->where('username', 'dokter.umum')->firstOrFail();
        $registration = $this->createWaitingRegistration();

        $this->actingAs($dokter)->post(route('emr.soap.save', $registration), [
            'blood_pressure' => '130/84',
            'temperature' => 37.2,
            'weight' => 64.0,
            'subjective' => 'Nyeri ulu hati berulang disertai mual.',
            'objective' => 'Nyeri tekan epigastrium (+).',
            'icd10_code' => 'K29.7',
            'plan' => 'Cek darah lengkap dan fungsi hati terlebih dahulu.',
            'follow_up_type' => 'penunjang_diagnostik',
            'diagnostic_notes' => 'Order Lab Darah Lengkap + SGOT/SGPT',
        ])->assertRedirect(route('emr.examine', $registration));

        $this->assertSame('diperiksa', $registration->fresh()->status);
        $this->assertSame('Order Lab Darah Lengkap + SGOT/SGPT', $registration->fresh()->medicalRecord->diagnostic_notes);
    }

    public function test_doctor_internal_referral_completes_current_visit_and_creates_target_polyclinic_queue(): void
    {
        $this->seed(DatabaseSeeder::class);
        $dokter = User::query()->where('username', 'dokter.umum')->firstOrFail();
        $poliJantung = Polyclinic::query()->where('code', 'POLI-JTG')->firstOrFail();
        $omeprazole = Medicine::query()->where('code', 'OBT-006')->firstOrFail();
        $registration = $this->createWaitingRegistration();

        $this->actingAs($dokter)->post(route('emr.soap.save', $registration), [
            'blood_pressure' => '150/95',
            'temperature' => 36.7,
            'weight' => 64.0,
            'subjective' => 'Nyeri ulu hati menjalar ke dada kiri.',
            'objective' => 'TD 150/95 mmHg, perlu evaluasi kardiologi.',
            'icd10_code' => 'I20.9',
            'plan' => 'Konsul rujuk internal ke Poliklinik Jantung hari ini.',
            'follow_up_type' => 'rujuk_internal',
            'referred_polyclinic_id' => $poliJantung->id,
            'items' => [
                [
                    'medicine_id' => $omeprazole->id,
                    'quantity' => 7,
                    'dosage' => '1 x 1 Kapsul',
                    'instructions' => 'Sebelum makan pagi',
                ],
            ],
        ])->assertRedirect(route('emr.index'));

        $this->assertSame('selesai', $registration->fresh()->status);
        $this->assertNotNull($registration->fresh()->prescription);

        $referredQueue = Registration::query()
            ->where('patient_id', $registration->patient_id)
            ->where('polyclinic_id', $poliJantung->id)
            ->where('registration_channel', 'rujukan_internal')
            ->first();

        $this->assertNotNull($referredQueue);
        $this->assertSame('menunggu', $referredQueue->status);

        $this->actingAs($dokter)
            ->get(route('emr.resume', $registration))
            ->assertOk()
            ->assertSee('I20.9');
    }

    public function test_clinician_can_search_icd10_catalog_and_print_follow_up_control_letter(): void
    {
        $this->seed(DatabaseSeeder::class);
        $dokter = User::query()->where('username', 'dokter.umum')->firstOrFail();

        $this->actingAs($dokter)
            ->get(route('emr.icd10', ['q' => 'Hipertensi']))
            ->assertOk()
            ->assertSee('I10')
            ->assertSee('Hipertensi Esensial');

        $registration = $this->createWaitingRegistration();
        $followUpDate = now()->addDays(14)->toDateString();

        $this->actingAs($dokter)->post(route('emr.soap.save', $registration), [
            'blood_pressure' => '148/92',
            'temperature' => 36.6,
            'weight' => 64.0,
            'subjective' => 'Tengkuk terasa berat sejak 3 hari terakhir.',
            'objective' => 'TD 148/92 mmHg, nadi reguler.',
            'icd10_code' => 'I10',
            'plan' => 'Evaluasi tekanan darah ulang 2 minggu ke depan.',
            'follow_up_type' => 'kontrol_ulang',
            'follow_up_date' => $followUpDate,
        ])->assertRedirect(route('emr.index'));

        $registration->refresh();
        $this->assertNotNull($registration->medicalRecord->control_letter_number);

        $this->actingAs($dokter)
            ->get(route('emr.letter', $registration))
            ->assertOk()
            ->assertSee($registration->medicalRecord->control_letter_number);
    }
}

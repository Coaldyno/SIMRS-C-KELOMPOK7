<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Prescription;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimrsOutpatientFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_umum_new_patient_flow_with_prescription_and_cashier_payment(): void
    {
        $this->seed(DatabaseSeeder::class);
        Registration::query()->delete();

        $loket = User::query()->where('username', 'loket')->firstOrFail();
        $perawat = User::query()->where('username', 'perawat')->firstOrFail();
        $dokter = User::query()->where('username', 'dokter.umum')->firstOrFail();
        $farmasi = User::query()->where('username', 'farmasi')->firstOrFail();
        $kasir = User::query()->where('username', 'kasir')->firstOrFail();

        $poliUmum = Polyclinic::query()->where('code', 'POLI-UMUM')->firstOrFail();
        $drRatna = Doctor::query()->where('polyclinic_id', $poliUmum->id)->firstOrFail();
        $paracetamol = Medicine::query()->where('code', 'OBT-001')->firstOrFail();
        $initialStock = $paracetamol->stock;

        // Tahap 1A: Zaka mendaftarkan Pasien Baru & auto-generate No. RM
        $resPatient = $this->actingAs($loket)->post(route('patients.store'), [
            'nik' => '3578991204990009',
            'kk_number' => '3578990101200009',
            'name' => 'Rizky Ramadhan',
            'gender' => 'L',
            'birth_place' => 'Surabaya',
            'birth_date' => '1999-04-12',
            'blood_type' => 'O',
            'phone' => '081234009988',
            'address' => 'Jl. Airlangga No. 10, Surabaya',
            'proceed_to_registration' => '1',
        ]);

        $patient = Patient::query()->where('nik', '3578991204990009')->firstOrFail();
        $this->assertStringStartsWith('RM-', $patient->rm_number);
        $resPatient->assertRedirect(route('registrations.create', ['patient_id' => $patient->id]));

        // Tahap 1B: Zaka menyimpan Registrasi Kunjungan Poli Umum
        $resReg = $this->actingAs($loket)->post(route('registrations.store'), [
            'patient_id' => $patient->id,
            'polyclinic_id' => $poliUmum->id,
            'doctor_id' => $drRatna->id,
            'payment_type' => 'umum',
            'complaint_initial' => 'Demam tinggi dan nyeri kepala',
        ]);
        $resReg->assertRedirect(route('registrations.index'));

        $registration = Registration::query()->where('patient_id', $patient->id)->firstOrFail();
        $this->assertSame('menunggu', $registration->status);
        $this->assertSame('A-001', $registration->queue_code);

        // Tahap 2A: Perawat Agnes memanggil pasien & menginput TTV
        $this->actingAs($perawat)
            ->post(route('emr.call', $registration))
            ->assertRedirect(route('emr.examine', $registration));

        $this->assertSame('diperiksa', $registration->fresh()->status);

        $this->actingAs($perawat)->post(route('emr.ttv.save', $registration), [
            'blood_pressure' => '120/80',
            'temperature' => 38.4,
            'weight' => 65.0,
            'height' => 170.0,
            'pulse' => 92,
            'nurse_notes' => 'Suhu subfebris-febris.',
        ])->assertRedirect(route('emr.examine', $registration));

        // Tahap 2B: Dokter mengisi SOAP + ICD-10 + E-Resep Obat
        $this->actingAs($dokter)->post(route('emr.soap.save', $registration), [
            'subjective' => 'Demam sejak 2 hari disertai sakit kepala.',
            'objective' => 'TD 120/80 mmHg, Suhu 38.4 C, faring hiperemis ringan.',
            'icd10_code' => 'R50.9',
            'diagnosis_name' => 'Demam (Febris) tidak spesifik',
            'plan' => 'Pemberian antipiretik Paracetamol dan istirahat cukup.',
            'follow_up_type' => 'selesai_layanan',
            'items' => [
                [
                    'medicine_id' => $paracetamol->id,
                    'quantity' => 10,
                    'dosage' => '3 x 1 Tablet',
                    'instructions' => 'Sesudah makan',
                ],
            ],
        ])->assertRedirect(route('emr.index'));

        $registration->refresh();
        $this->assertSame('selesai', $registration->status);

        $prescription = Prescription::query()->where('registration_id', $registration->id)->firstOrFail();
        $this->assertSame('menunggu', $prescription->status);

        // Kasir Dino belum boleh melunasi sebelum obat diserahkan Farmasi
        $this->actingAs($kasir)->post(route('billing.pay', $registration), [
            'payment_method' => 'tunai',
            'paid_amount' => 200000,
        ])->assertSessionHas('error');

        // Tahap 3: Apoteker Audrey menelaah resep & menyerahkan obat
        $this->actingAs($farmasi)->post(route('pharmacy.dispense', $prescription), [
            'review_patient' => '1',
            'review_drug' => '1',
            'review_dose' => '1',
            'pharmacy_notes' => 'Obat diserahkan lengkap dengan edukasi.',
        ])->assertRedirect(route('pharmacy.index'));

        $this->assertSame('diserahkan', $prescription->fresh()->status);
        $this->assertSame($initialStock - 10, $paracetamol->fresh()->stock);

        // Tahap 4: Kasir Dino memproses pembayaran Umum & mengecek Laporan
        $expectedTotal = (float) $poliUmum->registration_fee + (float) $drRatna->consultation_fee + (10 * (float) $paracetamol->price);
        $this->assertEquals(100000.0, $expectedTotal);

        $this->actingAs($kasir)->post(route('billing.pay', $registration), [
            'payment_method' => 'tunai',
            'paid_amount' => 150000,
        ])->assertRedirect(route('billing.show', $registration));

        $billing = Billing::query()->where('registration_id', $registration->id)->firstOrFail();
        $this->assertSame('lunas', $billing->status);
        $this->assertEquals(100000.0, (float) $billing->grand_total);
        $this->assertEquals(50000.0, (float) $billing->change_amount);

        $this->actingAs($kasir)->get(route('billing.reports'))
            ->assertOk()
            ->assertSee('Rizky Ramadhan')
            ->assertSee('R50.9');

        $this->actingAs($kasir)->get(route('billing.reports.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_bpjs_existing_patient_apm_checkin_without_prescription_goes_directly_to_claim_verification(): void
    {
        $this->seed(DatabaseSeeder::class);
        Registration::query()->delete();

        $patient = Patient::query()->whereNotNull('bpjs_number')->firstOrFail();
        $poliPdl = Polyclinic::query()->where('code', 'POLI-PDL')->firstOrFail();
        $drHendra = Doctor::query()->where('polyclinic_id', $poliPdl->id)->firstOrFail();
        $dokter = User::query()->where('username', 'dokter')->firstOrFail();
        $kasir = User::query()->where('username', 'kasir')->firstOrFail();

        // Check-In Mandiri di Kiosk APM tanpa login
        $resCheckIn = $this->post(route('apm.checkin'), [
            'patient_id' => $patient->id,
            'polyclinic_id' => $poliPdl->id,
            'doctor_id' => $drHendra->id,
            'payment_type' => 'bpjs',
            'referral_number' => '130104011226P000777',
            'fingerprint_verified' => '1',
            'complaint_initial' => 'Kontrol tekanan darah tanpa keluhan',
        ]);

        $registration = Registration::query()->where('patient_id', $patient->id)->firstOrFail();
        $resCheckIn->assertRedirect(route('apm.ticket', $registration));
        $this->assertSame('apm', $registration->registration_channel);
        $this->assertNotNull($registration->sep_number);
        $this->assertSame('menunggu', $registration->status);

        // Dokter menyelesaikan SOAP tanpa resep obat (Perlu Kontrol Ulang)
        $this->actingAs($dokter)->post(route('emr.soap.save', $registration), [
            'blood_pressure' => '128/82',
            'temperature' => 36.5,
            'weight' => 70.0,
            'subjective' => 'Tidak ada keluhan, evaluasi tekanan darah terkontrol.',
            'objective' => 'TD 128/82 mmHg, pemeriksaan fisik dalam batas normal.',
            'icd10_code' => 'I10',
            'diagnosis_name' => 'Hipertensi Esensial (Primer)',
            'plan' => 'Pertahankan pola hidup sehat, kontrol ulang bulan depan.',
            'follow_up_type' => 'kontrol_ulang',
            'follow_up_date' => now()->addDays(30)->toDateString(),
            'items' => [],
        ])->assertRedirect(route('emr.index'));

        $this->assertNull($registration->fresh()->prescription);
        $this->assertTrue($registration->fresh()->isReadyForBilling());

        // Kasir Dino langsung memverifikasi berkas SEP & ICD-10 untuk Klaim BPJS
        $this->actingAs($kasir)->post(route('billing.verify-claim', $registration), [
            'sep_number' => $registration->sep_number,
            'sep_verified' => '1',
            'icd10_verified' => '1',
            'resume_verified' => '1',
            'claim_notes' => 'SEP & ICD-10 sesuai untuk pengajuan klaim JKN.',
        ])->assertRedirect(route('billing.show', $registration));

        $billing = $registration->fresh()->billing;
        $this->assertSame('klaim_terverifikasi', $billing->status);
        $this->assertEquals(0.0, (float) $billing->paid_amount);
    }

    public function test_role_access_control_protects_admin_and_unit_modules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $loket = User::query()->where('username', 'loket')->firstOrFail();
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->actingAs($loket)->get(route('master.polyclinics.index'))->assertForbidden();
        $this->actingAs($loket)->get(route('billing.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('master.polyclinics.index'))->assertOk();
        $this->actingAs($admin)->post(route('master.polyclinics.store'), [
            'code' => 'POLI-SYARAF',
            'queue_prefix' => 'F',
            'name' => 'Poliklinik Neurologi / Syaraf',
            'room_location' => 'Lt. 2 R.205',
            'registration_fee' => 35000,
            'is_active' => '1',
        ])->assertRedirect(route('master.polyclinics.index'));

        $this->assertDatabaseHas('polyclinics', ['code' => 'POLI-SYARAF']);
    }
}

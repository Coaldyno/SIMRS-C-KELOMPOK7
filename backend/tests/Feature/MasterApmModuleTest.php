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

class MasterApmModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_polyclinics_and_doctors(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->post(route('master.polyclinics.store'), [
            'code' => 'poli-mata',
            'queue_prefix' => 'm',
            'name' => 'Poliklinik Mata',
            'room_location' => 'Lt. 2 Gedung IRJ - R.203',
            'registration_fee' => 35000,
            'is_active' => '1',
        ])->assertRedirect(route('master.polyclinics.index'));

        $poli = Polyclinic::query()->where('code', 'POLI-MATA')->firstOrFail();
        $this->assertSame('M', $poli->queue_prefix);

        $this->actingAs($admin)->post(route('master.doctors.store'), [
            'polyclinic_id' => $poli->id,
            'sip_number' => '503/SIP.DOK/099/2026',
            'name' => 'dr. Laila Nuraini, Sp.M',
            'specialization' => 'Spesialis Mata',
            'consultation_fee' => 135000,
            'schedule_notes' => 'Senin - Kamis, 08:00 - 13:00',
            'is_active' => '1',
        ])->assertRedirect(route('master.doctors.index'));

        $doctor = Doctor::query()->where('sip_number', '503/SIP.DOK/099/2026')->firstOrFail();
        $this->assertEquals(135000.0, (float) $doctor->consultation_fee);
    }

    public function test_public_apm_kiosk_looks_up_existing_patient_and_prints_queue_ticket(): void
    {
        $this->seed(DatabaseSeeder::class);
        Registration::query()->delete();

        $patient = Patient::query()->where('rm_number', 'RM-2026-0002')->firstOrFail();
        $poli = Polyclinic::query()->where('code', 'POLI-UMUM')->firstOrFail();
        $doctor = Doctor::query()->where('polyclinic_id', $poli->id)->firstOrFail();

        $this->post(route('apm.lookup'), ['identifier' => 'RM-TIDAK-ADA'])
            ->assertRedirect(route('apm.index'))
            ->assertSessionHas('error');

        $this->post(route('apm.lookup'), ['identifier' => $patient->nik])
            ->assertRedirect(route('apm.index', ['identifier' => $patient->rm_number]));

        $checkIn = $this->post(route('apm.checkin'), [
            'patient_id' => $patient->id,
            'polyclinic_id' => $poli->id,
            'doctor_id' => $doctor->id,
            'payment_type' => 'umum',
            'complaint_initial' => 'Pemeriksaan kesehatan umum',
        ]);

        $reg = Registration::query()->where('patient_id', $patient->id)->firstOrFail();
        $checkIn->assertRedirect(route('apm.ticket', $reg));
        $this->assertSame('apm', $reg->registration_channel);

        $this->get(route('apm.ticket', $reg))
            ->assertOk()
            ->assertSee($reg->queue_code)
            ->assertSee($patient->name);
    }
}

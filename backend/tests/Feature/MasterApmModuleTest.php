<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterAndUserSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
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

    public function test_formulary_can_save_catalog_fields_without_overwriting_stock(): void
    {
        $admin = User::factory()->role('admin')->create();
        $details = [
            'code' => 'OBT-KATALOG',
            'name' => 'Obat Katalog Uji',
            'category' => 'Tablet',
            'unit' => 'Tablet',
            'price' => 2000,
            'stock' => 99,
            'is_active' => '1',
        ];
        $this->actingAs($admin)->post(route('master.medicines.store'), $details)
            ->assertRedirect(route('master.medicines.index'));
        $medicine = Medicine::query()->where('code', 'OBT-KATALOG')->firstOrFail();
        $this->assertSame(0, $medicine->stock);

        $this->get(route('master.medicines.index', ['edit' => $medicine->id]))
            ->assertOk()->assertSee('Kelola stok di Farmasi')->assertDontSee('name="stock"', false);
        $this->post(route('pharmacy.stock.restock', $medicine), ['add_stock' => 17])->assertRedirect();
        $this->put(route('master.medicines.update', $medicine), array_replace($details, ['price' => 2500, 'stock' => 0]))
            ->assertRedirect(route('master.medicines.index'));
        $this->assertDatabaseHas(Medicine::class, ['id' => $medicine->id, 'price' => 2500, 'stock' => 17]);
    }

    public function test_doctor_account_options_and_validation_prevent_reusing_a_link(): void
    {
        $this->seed(MasterAndUserSeeder::class);
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $doctor = User::query()->where('username', 'dokter')->firstOrFail()->doctor()->firstOrFail();
        $other = User::query()->where('username', 'dokter.umum')->firstOrFail();
        $available = User::factory()->role('dokter')->create(['username' => 'dokter.tersedia']);
        $index = route('master.doctors.index');
        $edit = route('master.doctors.index', ['edit' => $doctor->id]);
        $details = $doctor->only(['polyclinic_id', 'user_id', 'sip_number', 'name', 'specialization', 'consultation_fee']);

        $this->actingAs($admin)->get($index)->assertOk()
            ->assertSee('Status Praktik')->assertSee('(dokter.tersedia)')
            ->assertDontSee('(dokter)')->assertDontSee('(dokter.umum)');
        $this->get($edit)->assertOk()->assertSee('(dokter)')->assertDontSee('(dokter.umum)');
        $this->get(route('master.employee-accounts.index'))->assertOk()->assertSee('Status Login')->assertSee('Lihat profil');

        $this->post(route('master.doctors.store'), array_replace($details, ['sip_number' => 'SIP-UJI-BARU']))
            ->assertSessionHasErrors('user_id');
        $this->put(route('master.doctors.update', $doctor), array_replace($details, ['user_id' => $other->id]))
            ->assertSessionHasErrors('user_id');
        $this->put(route('master.doctors.update', $doctor), array_replace($details, ['user_id' => $admin->id]))
            ->assertSessionHasErrors('user_id');
        $this->put(route('master.doctors.update', $doctor), $details)->assertRedirect($index);
        $this->put(route('master.doctors.update', $doctor), array_replace($details, ['user_id' => $available->id]))
            ->assertRedirect($index);

        $this->assertDatabaseHas(Doctor::class, ['id' => $doctor->id, 'user_id' => $available->id]);
        $this->expectException(UniqueConstraintViolationException::class);
        Doctor::create(array_replace($details, ['sip_number' => 'SIP-UJI-GANDA', 'user_id' => $available->id]));
    }
}

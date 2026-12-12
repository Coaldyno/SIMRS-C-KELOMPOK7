<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicineStockAdjustment;
use App\Models\Prescription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_pharmacist_can_view_prescription_queue_and_stock_monitoring_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $farmasi = User::query()->where('username', 'farmasi')->firstOrFail();

        $pendingPrescription = Prescription::query()->where('status', 'menunggu')->firstOrFail();

        $this->actingAs($farmasi)
            ->get(route('pharmacy.index'))
            ->assertOk()
            ->assertSee($pendingPrescription->prescription_number);

        // Membuka halaman detail mengubah status menunggu -> ditelaah
        $this->actingAs($farmasi)
            ->get(route('pharmacy.show', $pendingPrescription))
            ->assertOk()
            ->assertSee($pendingPrescription->registration->patient->name);

        $this->assertSame('ditelaah', $pendingPrescription->fresh()->status);

        // Halaman monitoring stok obat dapat diakses dan difilter
        $this->actingAs($farmasi)
            ->get(route('pharmacy.stock', ['q' => 'Paracetamol']))
            ->assertOk()
            ->assertSee('Paracetamol 500 mg');
    }

    public function test_dispensing_requires_three_accurate_review_checks_and_deducts_medicine_stock(): void
    {
        $this->seed(DatabaseSeeder::class);
        $farmasi = User::query()->where('username', 'farmasi')->firstOrFail();
        $prescription = Prescription::query()->with('items.medicine')->where('status', 'menunggu')->firstOrFail();
        $firstItem = $prescription->items->firstOrFail();
        $medicine = $firstItem->medicine;
        $initialStock = $medicine->stock;

        // Gagal jika checklist 3 tepat tidak lengkap
        $this->actingAs($farmasi)->post(route('pharmacy.dispense', $prescription), [
            'review_patient' => '1',
            'review_drug' => '1',
        ])->assertSessionHasErrors('review_dose');

        // Berhasil menyerahkan obat dan memotong stok
        $this->actingAs($farmasi)->post(route('pharmacy.dispense', $prescription), [
            'review_patient' => '1',
            'review_drug' => '1',
            'review_dose' => '1',
            'pharmacy_notes' => 'Pasien diedukasi minum obat rutin malam hari.',
        ])->assertRedirect(route('pharmacy.index'));

        $prescription->refresh();
        $this->assertSame('diserahkan', $prescription->status);
        $this->assertSame($farmasi->id, $prescription->pharmacist_id);
        $this->assertSame($initialStock - $firstItem->quantity, $medicine->fresh()->stock);

        // Cetak etiket dan bukti serah terima obat berhasil dibuka
        $this->actingAs($farmasi)
            ->get(route('pharmacy.label', $prescription))
            ->assertOk()
            ->assertSee($medicine->name);

        $this->actingAs($farmasi)
            ->get(route('pharmacy.receipt', $prescription))
            ->assertOk()
            ->assertSee('BUKTI TELAAH FARMASETIK');
    }

    public function test_dispensing_is_blocked_when_depo_medicine_stock_is_insufficient(): void
    {
        $this->seed(DatabaseSeeder::class);
        $farmasi = User::query()->where('username', 'farmasi')->firstOrFail();
        $prescription = Prescription::query()->with('items')->where('status', 'menunggu')->firstOrFail();
        $firstItem = $prescription->items->firstOrFail();

        Medicine::query()->where('id', $firstItem->medicine_id)->update(['stock' => 2]);

        $this->actingAs($farmasi)->post(route('pharmacy.dispense', $prescription), [
            'review_patient' => '1',
            'review_drug' => '1',
            'review_dose' => '1',
        ])->assertSessionHas('error');

        $this->assertNotSame('diserahkan', $prescription->fresh()->status);
        $this->assertSame(2, Medicine::query()->findOrFail($firstItem->medicine_id)->stock);
    }

    public function test_pharmacist_can_filter_low_stock_alerts_and_dispensing_history_log(): void
    {
        $this->seed(DatabaseSeeder::class);
        $farmasi = User::query()->where('username', 'farmasi')->firstOrFail();

        Medicine::query()->where('code', 'OBT-026')->update(['stock' => 12]);

        $this->actingAs($farmasi)
            ->get(route('pharmacy.stock', ['stock_filter' => 'low']))
            ->assertOk()
            ->assertSee('Azithromycin 500 mg');

        $dispensed = Prescription::query()->where('status', 'diserahkan')->firstOrFail();

        $this->actingAs($farmasi)
            ->get(route('pharmacy.history', [
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee($dispensed->prescription_number);
    }

    public function test_pharmacist_can_restock_medicine_directly_from_stock_monitoring(): void
    {
        $this->seed(DatabaseSeeder::class);
        $farmasi = User::query()->where('username', 'farmasi')->firstOrFail();
        $medicine = Medicine::query()->where('code', 'OBT-026')->firstOrFail();
        $beforeStock = $medicine->stock;

        $this->actingAs($farmasi)
            ->post(route('pharmacy.stock.restock', $medicine), [
                'add_stock' => 50,
            ])
            ->assertRedirect(route('pharmacy.stock'));

        $this->assertSame($beforeStock + 50, $medicine->fresh()->stock);
        $this->assertDatabaseHas(MedicineStockAdjustment::class, [
            'medicine_id' => $medicine->id,
            'user_id' => $farmasi->id,
            'type' => MedicineStockAdjustment::RESTOCK,
            'stock_before' => $beforeStock,
            'stock_after' => $beforeStock + 50,
        ]);
    }

    public function test_pharmacist_can_correct_stock_with_a_reason_and_a_current_quantity(): void
    {
        $medicine = Medicine::create(['code' => 'OBT-KOREKSI', 'name' => 'Obat Koreksi Uji', 'stock' => 30]);
        $pharmacist = User::factory()->role('farmasi')->create();
        $edit = route('pharmacy.stock', ['correct' => $medicine->id]);
        $correct = route('pharmacy.stock.correct', $medicine);
        $correction = ['expected_stock' => 30, 'stock_after' => 25, 'reason' => 'Hasil hitung fisik'];

        $this->actingAs(User::factory()->role('perawat')->create())->post($correct, $correction)->assertForbidden();
        $this->actingAs($pharmacist)->get($edit)->assertOk()->assertSee('Koreksi Stok Obat Koreksi Uji');
        $this->from($edit)->post($correct, array_replace($correction, ['reason' => '']))
            ->assertSessionHasErrors('reason');

        $this->post(route('pharmacy.stock.restock', $medicine), ['add_stock' => 5])->assertRedirect();
        $this->from($edit)->post($correct, $correction)->assertRedirect($edit)->assertSessionHasErrors('stock_after');
        $this->assertSame(35, $medicine->fresh()->stock);
        $this->assertDatabaseMissing(MedicineStockAdjustment::class, ['type' => MedicineStockAdjustment::CORRECTION]);

        $this->post($correct, array_replace($correction, ['expected_stock' => 35]))
            ->assertRedirect(route('pharmacy.stock'));
        $this->assertSame(25, $medicine->fresh()->stock);
        $this->assertDatabaseHas(MedicineStockAdjustment::class, [
            'medicine_id' => $medicine->id,
            'user_id' => $pharmacist->id,
            'operator_name' => $pharmacist->name,
            'type' => MedicineStockAdjustment::CORRECTION,
            'stock_before' => 35,
            'stock_after' => 25,
            'reason' => $correction['reason'],
        ]);
        $this->get(route('pharmacy.stock'))->assertOk()->assertSee('Hasil hitung fisik')->assertSee('35 → 25');
    }
}

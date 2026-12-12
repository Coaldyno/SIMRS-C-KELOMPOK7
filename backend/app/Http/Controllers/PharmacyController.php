<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Medicine;
use App\Models\MedicineStockAdjustment;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PharmacyController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->query('date', now()->toDateString());
        $status = $request->query('status');

        $prescriptions = Prescription::query()
            ->with([
                'registration.patient',
                'registration.polyclinic',
                'registration.doctor',
                'medicalRecord',
                'items.medicine',
                'pharmacist',
            ])
            ->whereHas('registration', fn ($q) => $q->whereDate('registration_date', $date))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 1 WHEN 'ditelaah' THEN 2 WHEN 'diserahkan' THEN 3 ELSE 99 END")
            ->orderBy('id')
            ->get();

        $counts = [
            'total' => $prescriptions->count(),
            'menunggu' => $prescriptions->whereIn('status', ['menunggu', 'ditelaah'])->count(),
            'diserahkan' => $prescriptions->where('status', 'diserahkan')->count(),
            'low_stock' => Medicine::query()->where('is_active', true)->where('stock', '<=', 25)->count(),
        ];

        return view('pharmacy.index', compact('prescriptions', 'date', 'status', 'counts'));
    }

    public function stock(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $stockFilter = $request->query('stock_filter', 'all');
        $correctionMedicine = $request->filled('correct')
            ? Medicine::query()->findOrFail($request->integer('correct'))
            : null;

        $categories = Medicine::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $medicines = Medicine::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when(in_array($stockFilter, ['low', 'menipis'], true), fn ($q) => $q->where('stock', '<=', 25))
            ->when($stockFilter === 'safe', fn ($q) => $q->where('stock', '>', 25))
            ->withSum([
                'prescriptionItems as dispensed_qty' => fn ($q) => $q->whereHas(
                    'prescription',
                    fn ($p) => $p->where('status', 'diserahkan')
                ),
            ], 'quantity')
            ->orderBy('stock')
            ->orderBy('code')
            ->get();

        $recentDispensed = PrescriptionItem::query()
            ->with(['medicine', 'prescription.registration.patient', 'prescription.pharmacist'])
            ->whereHas('prescription', fn ($q) => $q->where('status', 'diserahkan'))
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $adjustments = MedicineStockAdjustment::query()
            ->with('medicine:id,code,name,unit')
            ->latest('id')
            ->paginate(10, ['*'], 'adjustments_page')
            ->appends($request->only(['q', 'category', 'stock_filter']))
            ->fragment('riwayat-stok');

        $stockSummary = [
            'total_items' => Medicine::query()->count(),
            'active_items' => Medicine::query()->where('is_active', true)->count(),
            'low_stock_items' => Medicine::query()->where('stock', '<=', 25)->count(),
            'dispensed_today' => Prescription::query()
                ->where('status', 'diserahkan')
                ->whereDate('dispensed_at', now()->toDateString())
                ->count(),
        ];

        return view('pharmacy.stock', compact(
            'medicines',
            'categories',
            'recentDispensed',
            'correctionMedicine',
            'adjustments',
            'stockSummary',
            'search',
            'category',
            'stockFilter'
        ));
    }

    public function restock(Request $request, Medicine $medicine): RedirectResponse
    {
        $validated = $request->validate([
            'add_stock' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'add_stock.required' => 'Jumlah penambahan stok obat wajib diisi.',
            'add_stock.min' => 'Jumlah penambahan stok minimal 1.',
        ]);

        $added = (int) $validated['add_stock'];
        $total = DB::transaction(function () use ($request, $medicine, $added) {
            $lockedMedicine = Medicine::query()->lockForUpdate()->findOrFail($medicine->id);
            $total = $lockedMedicine->stock + $added;
            if ($total > Medicine::MAX_STOCK) {
                throw ValidationException::withMessages(['add_stock' => 'Total stok melebihi batas penyimpanan.']);
            }

            $this->saveStockAdjustment($lockedMedicine, $request->user(), MedicineStockAdjustment::RESTOCK, $total);

            return $total;
        }, 3);

        return redirect()->route('pharmacy.stock')
            ->with('success', "Stok {$medicine->name} berhasil ditambah +{$added} {$medicine->unit} (Total stok tersedia: {$total} {$medicine->unit}).");
    }

    public function correctStock(Request $request, Medicine $medicine): RedirectResponse
    {
        $validated = $request->validate([
            'expected_stock' => ['required', 'integer'],
            'stock_after' => ['required', 'integer', 'min:0', 'max:'.Medicine::MAX_STOCK],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'stock_after.required' => 'Jumlah stok hasil pemeriksaan wajib diisi.',
            'stock_after.min' => 'Jumlah stok hasil pemeriksaan minimal 0.',
            'reason.required' => 'Alasan koreksi stok wajib diisi.',
        ]);

        $total = (int) $validated['stock_after'];
        DB::transaction(function () use ($request, $medicine, $validated, $total) {
            $lockedMedicine = Medicine::query()->lockForUpdate()->findOrFail($medicine->id);
            if ($lockedMedicine->stock !== (int) $validated['expected_stock']) {
                throw ValidationException::withMessages([
                    'stock_after' => 'Stok berubah sejak formulir dibuka. Periksa stok terkini sebelum menyimpan koreksi.',
                ]);
            }
            if ($lockedMedicine->stock === $total) {
                throw ValidationException::withMessages(['stock_after' => 'Jumlah koreksi sama dengan stok saat ini.']);
            }

            $this->saveStockAdjustment(
                $lockedMedicine, $request->user(), MedicineStockAdjustment::CORRECTION, $total, $validated['reason']
            );
        }, 3);

        return redirect()->route('pharmacy.stock')
            ->with('success', "Stok {$medicine->name} berhasil dikoreksi menjadi {$total} {$medicine->unit}.");
    }

    private function saveStockAdjustment(Medicine $medicine, User $operator, string $type, int $total, ?string $reason = null): void
    {
        MedicineStockAdjustment::create([
            'medicine_id' => $medicine->id,
            'user_id' => $operator->id,
            'operator_name' => $operator->name,
            'type' => $type,
            'stock_before' => $medicine->stock,
            'stock_after' => $total,
            'reason' => $reason,
        ]);
        $medicine->update(['stock' => $total]);
    }

    public function show(Prescription $prescription): View
    {
        if ($prescription->status === 'menunggu') {
            Prescription::query()->whereKey($prescription->id)->where('status', 'menunggu')->update(['status' => 'ditelaah']);
            $prescription->refresh();
        }

        $prescription->load([
            'registration.patient',
            'registration.polyclinic',
            'registration.doctor',
            'medicalRecord',
            'items.medicine',
            'pharmacist',
        ]);

        return view('pharmacy.show', compact('prescription'));
    }

    public function dispense(Request $request, Prescription $prescription): RedirectResponse
    {
        if ($prescription->status === 'diserahkan') {
            return redirect()->route('pharmacy.show', $prescription)
                ->with('error', 'Resep obat ini sudah tercatat diserahkan sebelumnya.');
        }

        $validated = $request->validate([
            'review_patient' => ['required', 'accepted'],
            'review_drug' => ['required', 'accepted'],
            'review_dose' => ['required', 'accepted'],
            'pharmacy_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'review_patient.accepted' => 'Telaah Tepat Identitas Pasien wajib dicentang sebelum penyerahan obat.',
            'review_drug.accepted' => 'Telaah Tepat Obat & Alergi wajib dicentang sebelum penyerahan obat.',
            'review_dose.accepted' => 'Telaah Tepat Dosis & Aturan Pakai wajib dicentang sebelum penyerahan obat.',
        ]);

        try {
            $registrationStatus = DB::transaction(function () use ($prescription, $validated, $request) {
                $lockedPrescription = Prescription::query()->lockForUpdate()->findOrFail($prescription->id);
                if ($lockedPrescription->status === 'diserahkan') {
                    return null;
                }
                $lockedPrescription->load('items', 'registration');

                foreach ($lockedPrescription->items->sortBy('medicine_id') as $item) {
                    $medicine = Medicine::query()->lockForUpdate()->findOrFail($item->medicine_id);
                    if ($medicine->stock < $item->quantity) {
                        throw ValidationException::withMessages([
                            'stock' => "Stok {$medicine->name} tidak mencukupi (tersedia {$medicine->stock}, dibutuhkan {$item->quantity}).",
                        ]);
                    }
                    $medicine->decrement('stock', $item->quantity);
                }

                $lockedPrescription->update([
                    'pharmacist_id' => $request->user()->id,
                    'status' => 'diserahkan',
                    'review_patient' => true,
                    'review_drug' => true,
                    'review_dose' => true,
                    'pharmacy_notes' => $validated['pharmacy_notes'] ?? null,
                    'dispensed_at' => now(),
                ]);

                if ($lockedPrescription->registration->status === 'selesai') {
                    Billing::syncFromRegistration($lockedPrescription->registration->fresh(['polyclinic', 'doctor', 'prescriptions.items', 'billing']));
                }

                return $lockedPrescription->registration->status;
            }, 3);
        } catch (ValidationException $exception) {
            return back()->withInput()->with('error', $exception->validator->errors()->first());
        }

        if ($registrationStatus === null) {
            return redirect()->route('pharmacy.show', $prescription)
                ->with('error', 'Resep obat ini sudah tercatat diserahkan sebelumnya.');
        }

        $nextMsg = $registrationStatus === 'selesai'
            ? 'Pasien diteruskan ke Kasir / Verifikasi Klaim.'
            : 'Status poliklinik pasien masih DIPERIKSA (menunggu evaluasi penunjang oleh dokter).';

        return redirect()->route('pharmacy.index')
            ->with('success', "Obat untuk E-Resep {$prescription->prescription_number} ({$prescription->registration->patient->name}) telah diserahkan. {$nextMsg}");
    }

    public function printLabel(Prescription $prescription): View
    {
        $prescription->load([
            'registration.patient',
            'registration.polyclinic',
            'registration.doctor',
            'items.medicine',
            'pharmacist',
        ]);

        return view('pharmacy.label', compact('prescription'));
    }

    public function printReceipt(Prescription $prescription): View
    {
        $prescription->load([
            'registration.patient',
            'registration.polyclinic',
            'registration.doctor',
            'medicalRecord',
            'items.medicine',
            'pharmacist',
        ]);

        return view('pharmacy.receipt', compact('prescription'));
    }

    public function history(Request $request): View
    {
        $startDate = $request->query('start_date', now()->subDays(7)->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());

        $dispensedPrescriptions = Prescription::query()
            ->with([
                'registration.patient',
                'registration.polyclinic',
                'registration.doctor',
                'items.medicine',
                'pharmacist',
            ])
            ->where('status', 'diserahkan')
            ->whereDate('dispensed_at', '>=', $startDate)
            ->whereDate('dispensed_at', '<=', $endDate)
            ->orderByDesc('dispensed_at')
            ->get();

        $topMedicines = PrescriptionItem::query()
            ->with('medicine')
            ->whereHas('prescription', function ($query) use ($startDate, $endDate) {
                $query->where('status', 'diserahkan')
                    ->whereDate('dispensed_at', '>=', $startDate)
                    ->whereDate('dispensed_at', '<=', $endDate);
            })
            ->selectRaw('medicine_id, SUM(quantity) as total_qty, SUM(subtotal) as total_value')
            ->groupBy('medicine_id')
            ->orderByDesc('total_qty')
            ->limit(8)
            ->get();

        $metrics = [
            'prescriptions_count' => $dispensedPrescriptions->count(),
            'total_items_qty' => (int) $dispensedPrescriptions->sum(fn (Prescription $p) => $p->items->sum('quantity')),
            'total_drug_value' => (float) $dispensedPrescriptions->sum(fn (Prescription $p) => $p->totalAmount()),
        ];

        return view('pharmacy.history', compact(
            'dispensedPrescriptions',
            'topMedicines',
            'metrics',
            'startDate',
            'endDate'
        ));
    }
}

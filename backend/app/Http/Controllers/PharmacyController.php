<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $medicine->increment('stock', $added);

        return redirect()->route('pharmacy.stock')
            ->with('success', "Stok {$medicine->name} berhasil ditambah +{$added} {$medicine->unit} (Total stok tersedia: {$medicine->fresh()->stock} {$medicine->unit}).");
    }

    public function show(Prescription $prescription): View
    {
        if ($prescription->status === 'menunggu') {
            $prescription->update(['status' => 'ditelaah']);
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

        $prescription->load('items.medicine', 'registration');

        foreach ($prescription->items as $item) {
            if ($item->medicine->stock < $item->quantity) {
                return back()->withInput()->with(
                    'error',
                    "Stok {$item->medicine->name} tidak mencukupi (tersedia {$item->medicine->stock}, dibutuhkan {$item->quantity})."
                );
            }
        }

        DB::transaction(function () use ($prescription, $validated, $request) {
            foreach ($prescription->items as $item) {
                Medicine::query()
                    ->where('id', $item->medicine_id)
                    ->decrement('stock', $item->quantity);
            }

            $prescription->update([
                'pharmacist_id' => $request->user()->id,
                'status' => 'diserahkan',
                'review_patient' => true,
                'review_drug' => true,
                'review_dose' => true,
                'pharmacy_notes' => $validated['pharmacy_notes'] ?? null,
                'dispensed_at' => now(),
            ]);

            if ($prescription->registration->status === 'selesai') {
                Billing::syncFromRegistration($prescription->registration->fresh(['polyclinic', 'doctor', 'prescriptions.items', 'billing']));
            }
        });

        $nextMsg = $prescription->registration->status === 'selesai'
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

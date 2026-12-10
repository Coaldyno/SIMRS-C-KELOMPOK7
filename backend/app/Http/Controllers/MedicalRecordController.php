<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Doctor;
use App\Models\Icd10Code;
use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Models\Polyclinic;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MedicalRecordController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->query('date', now()->toDateString());
        $user = $request->user();

        $defaultPoliId = null;
        if ($user->role === 'dokter' && $user->doctor) {
            $defaultPoliId = $user->doctor->polyclinic_id;
        }

        $polyclinicId = $request->has('polyclinic_id')
            ? $request->query('polyclinic_id')
            : $defaultPoliId;
        $status = $request->query('status');

        $registrations = Registration::query()
            ->with(['patient', 'polyclinic', 'doctor', 'medicalRecord', 'prescription'])
            ->whereDate('registration_date', $date)
            ->where('status', '!=', 'batal')
            ->when($polyclinicId, fn ($q) => $q->where('polyclinic_id', $polyclinicId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE status WHEN 'diperiksa' THEN 1 WHEN 'menunggu' THEN 2 WHEN 'selesai' THEN 3 ELSE 99 END")
            ->orderBy('polyclinic_id')
            ->orderBy('queue_number')
            ->get();

        $polyclinics = Polyclinic::query()->where('is_active', true)->orderBy('code')->get();

        return view('emr.index', compact('registrations', 'polyclinics', 'date', 'polyclinicId', 'status'));
    }

    public function callPatient(Registration $registration): RedirectResponse
    {
        if ($registration->status === 'menunggu') {
            $registration->update([
                'status' => 'diperiksa',
                'called_at' => now(),
            ]);
        }

        return redirect()->route('emr.examine', $registration)
            ->with('success', "Pasien {$registration->patient->name} ({$registration->queue_code}) dipanggil ke ruang periksa. Status kunjungan: DIPERIKSA.");
    }

    public function examine(Request $request, Registration $registration): View
    {
        if ($registration->status === 'menunggu') {
            $registration->update([
                'status' => 'diperiksa',
                'called_at' => now(),
            ]);
        }

        $registration->load([
            'patient',
            'polyclinic',
            'doctor',
            'medicalRecord.nurse',
            'prescription.items.medicine',
            'prescriptions.items.medicine',
            'prescriptions.pharmacist',
        ]);

        $previousRecords = MedicalRecord::query()
            ->with(['registration.polyclinic', 'doctor', 'prescription.items.medicine'])
            ->where('patient_id', $registration->patient_id)
            ->where('registration_id', '!=', $registration->id)
            ->whereNotNull('examined_at')
            ->orderByDesc('examined_at')
            ->limit(5)
            ->get();

        $selectedCode = (string) $request->old('icd10_code', $registration->medicalRecord?->icd10_code);
        $icd10Codes = Icd10Code::query()
            ->orderByRaw("CASE WHEN code = ? THEN 0 WHEN name_id <> '' THEN 1 ELSE 2 END", [$selectedCode])
            ->orderBy('code')
            ->limit(50)
            ->get();
        $medicines = Medicine::query()->where('is_active', true)->orderBy('name')->get();
        $otherPolyclinics = Polyclinic::query()
            ->where('is_active', true)
            ->where('id', '!=', $registration->polyclinic_id)
            ->with(['doctors' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        return view('emr.examine', compact(
            'registration',
            'previousRecords',
            'icd10Codes',
            'medicines',
            'otherPolyclinics'
        ));
    }

    public function saveTtv(Request $request, Registration $registration): RedirectResponse
    {
        $validated = $request->validate([
            'blood_pressure' => ['required', 'string', 'max:20', 'regex:/^\d{2,3}\/\d{2,3}$/'],
            'temperature' => ['required', 'numeric', 'between:30,45'],
            'weight' => ['required', 'numeric', 'between:1,300'],
            'height' => ['nullable', 'numeric', 'between:30,250'],
            'pulse' => ['nullable', 'integer', 'between:30,240'],
            'respiratory_rate' => ['nullable', 'integer', 'between:8,80'],
            'nurse_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'blood_pressure.regex' => 'Format Tekanan Darah (Tensi) harus Sistolik/Diastolik, contoh: 120/80.',
        ]);

        DB::transaction(function () use ($registration, $validated, $request) {
            if ($registration->status === 'menunggu') {
                $registration->update([
                    'status' => 'diperiksa',
                    'called_at' => now(),
                ]);
            }

            MedicalRecord::updateOrCreate(
                ['registration_id' => $registration->id],
                [
                    'patient_id' => $registration->patient_id,
                    'doctor_id' => $registration->doctor_id,
                    'nurse_id' => $request->user()->id,
                    'blood_pressure' => $validated['blood_pressure'],
                    'temperature' => $validated['temperature'],
                    'weight' => $validated['weight'],
                    'height' => $validated['height'] ?? null,
                    'pulse' => $validated['pulse'] ?? null,
                    'respiratory_rate' => $validated['respiratory_rate'] ?? null,
                    'nurse_notes' => $validated['nurse_notes'] ?? null,
                    'ttv_recorded_at' => now(),
                ]
            );
        });

        return redirect()->route('emr.examine', $registration)
            ->with('success', 'Data Tanda-Tanda Vital (TTV) asesmen awal perawat berhasil disimpan. Pasien siap diperiksa Dokter.');
    }

    public function saveSoap(Request $request, Registration $registration): RedirectResponse
    {
        if (! $request->user()->hasRole('dokter')) {
            abort(403, 'Pengisian diagnosa SOAP dan resep obat hanya dapat dilakukan oleh Dokter Pemeriksa.');
        }

        $validated = $request->validate([
            'blood_pressure' => ['nullable', 'string', 'max:20'],
            'temperature' => ['nullable', 'numeric', 'between:30,45'],
            'weight' => ['nullable', 'numeric', 'between:1,300'],
            'subjective' => ['required', 'string', 'max:3000'],
            'objective' => ['required', 'string', 'max:3000'],
            'icd10_code' => ['required', 'string', 'max:15'],
            'diagnosis_name' => ['nullable', 'string', 'max:255'],
            'assessment_notes' => ['nullable', 'string', 'max:1500'],
            'plan' => ['required', 'string', 'max:3000'],
            'follow_up_type' => ['required', 'in:selesai_layanan,kontrol_ulang,rujuk_internal,penunjang_diagnostik'],
            'follow_up_date' => ['nullable', 'required_if:follow_up_type,kontrol_ulang', 'date', 'after:today'],
            'referred_polyclinic_id' => ['nullable', 'required_if:follow_up_type,rujuk_internal', 'exists:polyclinics,id'],
            'diagnostic_notes' => ['nullable', 'required_if:follow_up_type,penunjang_diagnostik', 'string', 'max:1500'],
            'items' => ['nullable', 'array'],
            'items.*.medicine_id' => ['nullable', 'exists:medicines,id'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.dosage' => ['nullable', 'string', 'max:120'],
            'items.*.instructions' => ['nullable', 'string', 'max:180'],
        ], [
            'follow_up_date.required_if' => 'Tanggal rencana kontrol wajib diisi apabila memilih Perlu Kontrol Ulang.',
            'referred_polyclinic_id.required_if' => 'Poliklinik tujuan rujukan wajib dipilih untuk Rujuk Internal.',
            'diagnostic_notes.required_if' => 'Rincian permintaan Lab/Radiologi wajib diisi untuk Order Penunjang Diagnostik.',
        ]);

        $icdRecord = Icd10Code::query()->where('code', strtoupper(trim($validated['icd10_code'])))->first();
        $diagnosisName = ($validated['diagnosis_name'] ?? null) ?: ($icdRecord?->displayName() ?: 'Diagnosa Klinis Rawat Jalan');

        $validPrescriptionRows = collect($validated['items'] ?? [])
            ->filter(fn ($row) => ! empty($row['medicine_id']) && ! empty($row['quantity']))
            ->values();

        foreach ($validPrescriptionRows as $row) {
            $med = Medicine::query()->find($row['medicine_id']);
            if ($med && $med->stock < (int) $row['quantity']) {
                return back()->withInput()->with('error', "Stok obat {$med->name} di Depo Farmasi hanya tersisa {$med->stock} {$med->unit}.");
            }
        }

        $isDiagnosticPending = $validated['follow_up_type'] === 'penunjang_diagnostik';

        DB::transaction(function () use ($registration, $validated, $diagnosisName, $validPrescriptionRows, $isDiagnosticPending) {
            $existingMr = $registration->medicalRecord;

            $controlLetter = $existingMr?->control_letter_number;
            if ($validated['follow_up_type'] === 'kontrol_ulang' && ! $controlLetter) {
                $controlLetter = sprintf('SKDP/%s/%04d', now()->format('Y/m'), $registration->id);
            }

            $medicalRecord = MedicalRecord::updateOrCreate(
                ['registration_id' => $registration->id],
                [
                    'patient_id' => $registration->patient_id,
                    'doctor_id' => $registration->doctor_id,
                    'blood_pressure' => ($validated['blood_pressure'] ?? null) ?: $existingMr?->blood_pressure,
                    'temperature' => ($validated['temperature'] ?? null) ?: $existingMr?->temperature,
                    'weight' => ($validated['weight'] ?? null) ?: $existingMr?->weight,
                    'subjective' => $validated['subjective'],
                    'objective' => $validated['objective'],
                    'icd10_code' => strtoupper(trim($validated['icd10_code'])),
                    'diagnosis_name' => $diagnosisName,
                    'assessment_notes' => $validated['assessment_notes'] ?? null,
                    'plan' => $validated['plan'],
                    'follow_up_type' => $validated['follow_up_type'],
                    'follow_up_date' => $validated['follow_up_type'] === 'kontrol_ulang' ? $validated['follow_up_date'] : null,
                    'control_letter_number' => $validated['follow_up_type'] === 'kontrol_ulang' ? $controlLetter : null,
                    'referred_polyclinic_id' => $validated['follow_up_type'] === 'rujuk_internal' ? $validated['referred_polyclinic_id'] : null,
                    'diagnostic_notes' => $validated['diagnostic_notes'] ?? null,
                    'has_prescription' => ! $isDiagnosticPending && $validPrescriptionRows->isNotEmpty(),
                    'examined_at' => now(),
                ]
            );

            if ($isDiagnosticPending && $registration->status === 'menunggu') {
                $registration->update([
                    'status' => 'diperiksa',
                    'called_at' => now(),
                ]);
            }

            $dateStr = $registration->registration_date->format('Y-m-d');
            $pendingPrescription = $registration->prescriptions()
                ->where('status', '!=', 'diserahkan')
                ->latest('id')
                ->first();

            if ($validPrescriptionRows->isNotEmpty()) {
                if ($pendingPrescription) {
                    $pendingPrescription->update([
                        'medical_record_id' => $medicalRecord->id,
                    ]);
                    $prescription = $pendingPrescription;
                } else {
                    $prescription = Prescription::create([
                        'prescription_number' => Prescription::generatePrescriptionNumber($dateStr),
                        'registration_id' => $registration->id,
                        'medical_record_id' => $medicalRecord->id,
                        'status' => 'menunggu',
                    ]);
                }

                $prescription->items()->delete();

                foreach ($validPrescriptionRows as $row) {
                    $medicine = Medicine::query()->findOrFail($row['medicine_id']);
                    $qty = (int) $row['quantity'];
                    $unitPrice = (float) $medicine->price;

                    PrescriptionItem::create([
                        'prescription_id' => $prescription->id,
                        'medicine_id' => $medicine->id,
                        'quantity' => $qty,
                        'dosage' => ($row['dosage'] ?? null) ?: '3 x 1 sehari',
                        'instructions' => $row['instructions'] ?? 'Sesudah makan',
                        'unit_price' => $unitPrice,
                        'subtotal' => $qty * $unitPrice,
                    ]);
                }
            } elseif ($pendingPrescription) {
                $pendingPrescription->delete();
            }

            $hasAnyPrescription = $registration->prescriptions()->exists();
            if ($medicalRecord->has_prescription !== $hasAnyPrescription) {
                $medicalRecord->update(['has_prescription' => $hasAnyPrescription]);
            }

            if (! $isDiagnosticPending) {
                $registration->update([
                    'status' => 'selesai',
                    'completed_at' => now(),
                ]);

                // Rujukan Internal Antar Poliklinik menerbitkan antrean baru ke poli tujuan sesuai Flowchart
                if ($validated['follow_up_type'] === 'rujuk_internal' && ! empty($validated['referred_polyclinic_id'])) {
                    $targetPoli = Polyclinic::query()->find($validated['referred_polyclinic_id']);
                    $targetDoctor = Doctor::query()
                        ->where('polyclinic_id', $targetPoli?->id)
                        ->where('is_active', true)
                        ->first();

                    if ($targetPoli && $targetDoctor) {
                        $alreadyReferred = Registration::query()
                            ->whereDate('registration_date', $dateStr)
                            ->where('patient_id', $registration->patient_id)
                            ->where('polyclinic_id', $targetPoli->id)
                            ->where('registration_channel', 'rujukan_internal')
                            ->exists();

                        if (! $alreadyReferred) {
                            $nextQ = Registration::generateNextQueue($targetPoli, $dateStr);
                            Registration::create([
                                'registration_number' => Registration::generateRegistrationNumber($dateStr),
                                'registration_date' => $dateStr,
                                'queue_number' => $nextQ['queue_number'],
                                'queue_code' => $nextQ['queue_code'],
                                'patient_id' => $registration->patient_id,
                                'polyclinic_id' => $targetPoli->id,
                                'doctor_id' => $targetDoctor->id,
                                'registered_by' => auth()->id(),
                                'registration_channel' => 'rujukan_internal',
                                'payment_type' => $registration->payment_type,
                                'guarantor_notes' => $registration->guarantor_notes,
                                'referral_number' => $registration->referral_number,
                                'sep_number' => $registration->sep_number,
                                'fingerprint_verified' => $registration->fingerprint_verified,
                                'complaint_initial' => "Rujukan Internal dari {$registration->polyclinic->name} ({$medicalRecord->icd10_code})",
                                'status' => 'menunggu',
                            ]);
                        }
                    }
                }

                $registration->unsetRelation('prescription');
                $registration->unsetRelation('prescriptions');
                Billing::syncFromRegistration($registration->fresh(['polyclinic', 'doctor', 'prescriptions.items', 'billing']));
            }
        });

        if ($isDiagnosticPending) {
            $rxNote = $validPrescriptionRows->isNotEmpty()
                ? ' E-Resep awal telah disimpan dan langsung diteruskan ke antrean Depo Farmasi.'
                : '';

            return redirect()->route('emr.examine', $registration)
                ->with('success', "Order Penunjang Diagnostik (Lab/Radiologi) dicatat.{$rxNote} Status kunjungan tetap DIPERIKSA hingga hasil penunjang dievaluasi dokter.");
        }

        $hasAnyRx = $registration->prescriptions()->exists();
        $nextDestination = $hasAnyRx
            ? 'E-Resep otomatis diteruskan ke antrean Depo Farmasi IRJ.'
            : 'Tanpa E-Resep — pasien langsung diteruskan ke Kasir / Verifikasi Klaim JKN.';

        return redirect()->route('emr.index')
            ->with('success', "Pemeriksaan SOAP pasien {$registration->patient->name} selesai disimpan. {$nextDestination}");
    }

    public function printResume(Registration $registration): View
    {
        $registration->load(['patient', 'polyclinic', 'doctor', 'medicalRecord.referredPolyclinic', 'prescription.items.medicine', 'prescriptions.items.medicine']);

        return view('emr.print_resume', compact('registration'));
    }

    public function icd10Catalog(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $chapter = strtoupper(trim((string) $request->query('chapter', '')));

        $codes = Icd10Code::query()
            ->matching($search)
            ->when($chapter !== '', fn ($q) => $q->where('code', 'like', "{$chapter}%"))
            ->orderBy('code')
            ->paginate(50)
            ->withQueryString();

        $usageCounts = MedicalRecord::query()
            ->whereIn('icd10_code', $codes->pluck('code'))
            ->selectRaw('icd10_code, COUNT(*) as total')
            ->groupBy('icd10_code')
            ->pluck('total', 'icd10_code');

        return view('emr.icd10', compact('codes', 'usageCounts', 'search', 'chapter'));
    }

    public function searchIcd10(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'max:100']]);
        $search = trim($validated['q']);

        $codes = Icd10Code::query()
            ->matching($search)
            ->orderByRaw('CASE WHEN code = ? THEN 0 ELSE 1 END', [strtoupper($search)])
            ->orderBy('code')
            ->limit(25)
            ->get(['code', 'name_id', 'name_en'])
            ->map(fn (Icd10Code $item) => ['code' => $item->code, 'name' => $item->displayName()]);

        return response()->json($codes);
    }

    public function printFollowUpLetter(Registration $registration): View
    {
        $registration->load(['patient', 'polyclinic', 'doctor', 'medicalRecord.referredPolyclinic']);

        return view('emr.print_letter', compact('registration'));
    }
}

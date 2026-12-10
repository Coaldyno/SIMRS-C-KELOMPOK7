<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Polyclinic;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->query('date', now()->toDateString());
        $tab = $request->query('tab', 'all');

        $completedRegistrations = Registration::query()
            ->with(['patient', 'polyclinic', 'doctor', 'medicalRecord', 'prescription.items', 'prescriptions.items', 'billing.cashier'])
            ->whereDate('registration_date', $date)
            ->where('status', '!=', 'batal')
            ->orderByRaw("CASE status WHEN 'selesai' THEN 1 WHEN 'diperiksa' THEN 2 WHEN 'menunggu' THEN 3 ELSE 99 END")
            ->orderByDesc('completed_at')
            ->orderBy('queue_number')
            ->get();

        foreach ($completedRegistrations->where('status', 'selesai') as $reg) {
            if (! $reg->billing) {
                $synced = Billing::syncFromRegistration($reg);
                $reg->setRelation('billing', $synced);
            }
        }

        $filtered = $completedRegistrations->filter(function (Registration $reg) use ($tab) {
            $isSettled = $reg->billing && in_array($reg->billing->status, ['lunas', 'klaim_terverifikasi'], true);

            return match ($tab) {
                'umum' => $reg->payment_type === 'umum' && ! $isSettled,
                'bpjs' => $reg->payment_type === 'bpjs' && ! $isSettled,
                'selesai' => $isSettled,
                default => true,
            };
        });

        $summary = [
            'pending_umum' => $completedRegistrations->filter(
                fn (Registration $r) => $r->status === 'selesai' && $r->payment_type === 'umum' && (! $r->billing || $r->billing->status === 'belum_selesai')
            )->count(),
            'pending_bpjs' => $completedRegistrations->filter(
                fn (Registration $r) => $r->status === 'selesai' && $r->payment_type === 'bpjs' && (! $r->billing || $r->billing->status === 'belum_selesai')
            )->count(),
            'settled_count' => $completedRegistrations->filter(
                fn (Registration $r) => $r->billing && in_array($r->billing->status, ['lunas', 'klaim_terverifikasi'], true)
            )->count(),
            'cash_collected' => (float) $completedRegistrations
                ->filter(fn (Registration $r) => $r->billing?->status === 'lunas')
                ->sum(fn (Registration $r) => (float) $r->billing->grand_total),
        ];

        return view('billing.index', [
            'registrations' => $filtered,
            'date' => $date,
            'tab' => $tab,
            'summary' => $summary,
        ]);
    }

    public function markRegistrationFeePaid(Registration $registration): RedirectResponse
    {
        if ($registration->payment_type !== 'umum') {
            return back()->with('error', 'Pembayaran karcis awal hanya berlaku untuk pasien Umum.');
        }

        $registration->update(['registration_fee_paid' => true]);

        return back()->with('success', "Pembayaran karcis pendaftaran awal untuk {$registration->patient->name} ({$registration->queue_code}) telah dicatat.");
    }

    public function show(Registration $registration): View|RedirectResponse
    {
        if ($registration->status !== 'selesai') {
            return redirect()->route('billing.index')
                ->with('error', 'Pemeriksaan poliklinik pasien ini belum selesai.');
        }

        $registration->load([
            'patient',
            'polyclinic',
            'doctor',
            'medicalRecord',
            'prescription.items.medicine',
            'prescription.pharmacist',
            'prescriptions.items.medicine',
            'prescriptions.pharmacist',
            'billing.cashier',
        ]);

        $billing = Billing::syncFromRegistration($registration);
        $registration->setRelation('billing', $billing->load('cashier'));

        return view('billing.show', compact('registration', 'billing'));
    }

    public function processPayment(Request $request, Registration $registration): RedirectResponse
    {
        if ($registration->payment_type !== 'umum') {
            return back()->with('error', 'Kunjungan BPJS diproses melalui alur Verifikasi Klaim JKN.');
        }

        if (! $registration->isReadyForBilling()) {
            return back()->with('error', 'Pastikan pemeriksaan poliklinik telah selesai dan resep obat (bila ada) sudah diserahkan oleh Farmasi.');
        }

        $billing = Billing::syncFromRegistration($registration);

        if ($billing->status === 'lunas') {
            return redirect()->route('billing.show', $registration)
                ->with('error', 'Tagihan kunjungan ini sudah berstatus LUNAS.');
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:tunai,qris,debit'],
            'paid_amount' => ['required', 'numeric', 'min:'.((float) $billing->grand_total)],
        ], [
            'paid_amount.min' => 'Nominal pembayaran tidak boleh kurang dari total tagihan kunjungan.',
        ]);

        $paidAmount = (float) $validated['paid_amount'];
        $grandTotal = (float) $billing->grand_total;

        DB::transaction(function () use ($billing, $registration, $validated, $paidAmount, $grandTotal, $request) {
            $billing->update([
                'cashier_id' => $request->user()->id,
                'payment_method' => $validated['payment_method'],
                'paid_amount' => $paidAmount,
                'change_amount' => max(0, $paidAmount - $grandTotal),
                'status' => 'lunas',
                'paid_at' => now(),
            ]);

            $registration->update(['registration_fee_paid' => true]);
        });

        return redirect()->route('billing.show', $registration)
            ->with('success', "Pembayaran tagihan {$billing->invoice_number} berhasil dilunasi. Siklus kunjungan pasien {$registration->patient->name} selesai.");
    }

    public function verifyBpjsClaim(Request $request, Registration $registration): RedirectResponse
    {
        if ($registration->payment_type !== 'bpjs') {
            return back()->with('error', 'Kunjungan Umum harus diselesaikan melalui pembayaran kasir.');
        }

        if (! $registration->isReadyForBilling()) {
            return back()->with('error', 'Pastikan pemeriksaan poliklinik telah selesai dan resep obat (bila ada) sudah diserahkan oleh Farmasi.');
        }

        $billing = Billing::syncFromRegistration($registration);

        if ($billing->status === 'klaim_terverifikasi') {
            return redirect()->route('billing.show', $registration)
                ->with('error', 'Berkas klaim BPJS kunjungan ini sudah terverifikasi sebelumnya.');
        }

        $validated = $request->validate([
            'sep_number' => ['required', 'string', 'max:60'],
            'sep_verified' => ['required', 'accepted'],
            'icd10_verified' => ['required', 'accepted'],
            'resume_verified' => ['required', 'accepted'],
            'claim_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'sep_verified.accepted' => 'Verifikasi keabsahan Nomor SEP & Rujukan wajib dicentang.',
            'icd10_verified.accepted' => 'Verifikasi kelengkapan kode diagnosa ICD-10 wajib dicentang.',
            'resume_verified.accepted' => 'Verifikasi kesesuaian resume pelayanan & farmasi wajib dicentang.',
        ]);

        DB::transaction(function () use ($billing, $registration, $validated, $request) {
            $registration->update([
                'sep_number' => strtoupper(trim($validated['sep_number'])),
            ]);

            $billing->update([
                'cashier_id' => $request->user()->id,
                'payment_method' => 'klaim_bpjs',
                'paid_amount' => 0,
                'change_amount' => 0,
                'sep_verified' => true,
                'icd10_verified' => true,
                'resume_verified' => true,
                'claim_notes' => $validated['claim_notes'] ?? null,
                'status' => 'klaim_terverifikasi',
                'paid_at' => now(),
            ]);
        });

        return redirect()->route('billing.show', $registration)
            ->with('success', "Berkas SEP & diagnosa ICD-10 pasien {$registration->patient->name} berhasil diverifikasi untuk pengajuan Klaim JKN.");
    }

    public function printInvoice(Registration $registration): View
    {
        $registration->load([
            'patient',
            'polyclinic',
            'doctor',
            'medicalRecord',
            'prescription.items.medicine',
            'prescriptions.items.medicine',
            'billing.cashier',
        ]);

        $billing = $registration->billing ?? Billing::syncFromRegistration($registration);

        return view('billing.print', compact('registration', 'billing'));
    }

    public function reports(Request $request): View
    {
        $startDate = $request->query('start_date', now()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());
        $polyclinicId = $request->query('polyclinic_id');
        $paymentType = $request->query('payment_type');

        $registrations = Registration::query()
            ->with(['patient', 'polyclinic', 'doctor', 'medicalRecord', 'prescription.items', 'billing'])
            ->whereDate('registration_date', '>=', $startDate)
            ->whereDate('registration_date', '<=', $endDate)
            ->where('status', '!=', 'batal')
            ->when($polyclinicId, fn ($q) => $q->where('polyclinic_id', $polyclinicId))
            ->when($paymentType, fn ($q) => $q->where('payment_type', $paymentType))
            ->orderBy('registration_date')
            ->orderBy('polyclinic_id')
            ->orderBy('queue_number')
            ->get();

        $polyclinics = Polyclinic::query()->orderBy('code')->get();

        $perPolyclinic = $polyclinics->map(function (Polyclinic $poli) use ($registrations) {
            $rows = $registrations->where('polyclinic_id', $poli->id);
            $umumRevenue = $rows->filter(fn (Registration $r) => $r->billing?->status === 'lunas')
                ->sum(fn (Registration $r) => (float) $r->billing->grand_total);
            $bpjsClaimValue = $rows->filter(fn (Registration $r) => $r->billing?->status === 'klaim_terverifikasi')
                ->sum(fn (Registration $r) => (float) $r->billing->grand_total);

            return [
                'polyclinic' => $poli,
                'total_visits' => $rows->count(),
                'umum_count' => $rows->where('payment_type', 'umum')->count(),
                'bpjs_count' => $rows->where('payment_type', 'bpjs')->count(),
                'loket_count' => $rows->where('registration_channel', 'loket')->count(),
                'apm_count' => $rows->where('registration_channel', 'apm')->count(),
                'completed_poli' => $rows->where('status', 'selesai')->count(),
                'umum_revenue' => (float) $umumRevenue,
                'bpjs_claim_value' => (float) $bpjsClaimValue,
            ];
        })->when($polyclinicId, fn ($col) => $col->filter(fn ($row) => (string) $row['polyclinic']->id === (string) $polyclinicId));

        $totals = [
            'visits' => $registrations->count(),
            'umum_visits' => $registrations->where('payment_type', 'umum')->count(),
            'bpjs_visits' => $registrations->where('payment_type', 'bpjs')->count(),
            'umum_revenue' => (float) $registrations
                ->filter(fn (Registration $r) => $r->billing?->status === 'lunas')
                ->sum(fn (Registration $r) => (float) $r->billing->grand_total),
            'bpjs_claim_total' => (float) $registrations
                ->filter(fn (Registration $r) => $r->billing?->status === 'klaim_terverifikasi')
                ->sum(fn (Registration $r) => (float) $r->billing->grand_total),
            'unsettled_total' => (float) $registrations
                ->filter(fn (Registration $r) => $r->billing && $r->billing->status === 'belum_selesai')
                ->sum(fn (Registration $r) => (float) $r->billing->grand_total),
        ];

        return view('billing.reports', compact(
            'registrations',
            'polyclinics',
            'perPolyclinic',
            'totals',
            'startDate',
            'endDate',
            'polyclinicId',
            'paymentType'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $startDate = $request->query('start_date', now()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());
        $polyclinicId = $request->query('polyclinic_id');
        $paymentType = $request->query('payment_type');

        $registrations = Registration::query()
            ->with(['patient', 'polyclinic', 'doctor', 'medicalRecord', 'billing'])
            ->whereDate('registration_date', '>=', $startDate)
            ->whereDate('registration_date', '<=', $endDate)
            ->where('status', '!=', 'batal')
            ->when($polyclinicId, fn ($q) => $q->where('polyclinic_id', $polyclinicId))
            ->when($paymentType, fn ($q) => $q->where('payment_type', $paymentType))
            ->orderBy('registration_date')
            ->orderBy('queue_number')
            ->get();

        $filename = "laporan-irj-{$startDate}-sd-{$endDate}.csv";

        return response()->streamDownload(function () use ($registrations) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Tanggal',
                'No Registrasi',
                'Antrean',
                'Kanal',
                'No RM',
                'Nama Pasien',
                'Poliklinik',
                'Dokter',
                'Penjamin',
                'No SEP',
                'Kode ICD-10',
                'Diagnosa',
                'Biaya Pendaftaran',
                'Jasa Dokter',
                'Biaya Obat',
                'Total Tagihan',
                'Status Administrasi',
            ]);

            foreach ($registrations as $reg) {
                fputcsv($out, [
                    $reg->registration_date->format('Y-m-d'),
                    $reg->registration_number,
                    $reg->queue_code,
                    strtoupper($reg->registration_channel),
                    $reg->patient->rm_number,
                    $reg->patient->name,
                    $reg->polyclinic->name,
                    $reg->doctor->name,
                    strtoupper($reg->payment_type),
                    $reg->sep_number ?: '-',
                    $reg->medicalRecord?->icd10_code ?: '-',
                    $reg->medicalRecord?->diagnosis_name ?: '-',
                    (float) ($reg->billing?->registration_fee ?? $reg->polyclinic->registration_fee),
                    (float) ($reg->billing?->consultation_fee ?? $reg->doctor->consultation_fee),
                    (float) ($reg->billing?->medicine_total ?? 0),
                    (float) ($reg->billing?->grand_total ?? 0),
                    $reg->billing?->status ?? $reg->status,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

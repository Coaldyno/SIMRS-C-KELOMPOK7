<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApmController extends Controller
{
    public function index(Request $request): View
    {
        $patient = null;
        $identifier = trim((string) $request->query('identifier', ''));

        if ($identifier !== '') {
            $patient = Patient::query()
                ->where('rm_number', $identifier)
                ->orWhere('nik', $identifier)
                ->orWhere('bpjs_number', $identifier)
                ->first();
        }

        $polyclinics = Polyclinic::query()
            ->where('is_active', true)
            ->with(['doctors' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('code')
            ->get();

        $samplePatients = Patient::query()
            ->orderBy('rm_number')
            ->limit(4)
            ->get(['rm_number', 'nik', 'bpjs_number', 'name']);

        return view('apm.index', compact('patient', 'identifier', 'polyclinics', 'samplePatients'));
    }

    public function lookupPatient(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:30'],
        ]);

        $identifier = trim($validated['identifier']);

        $patient = Patient::query()
            ->where('rm_number', $identifier)
            ->orWhere('nik', $identifier)
            ->orWhere('bpjs_number', $identifier)
            ->first();

        if (! $patient) {
            return redirect()->route('apm.index')
                ->withInput()
                ->with('error', 'Data pasien tidak ditemukan. Pasien Baru yang belum memiliki No. RM silakan mendaftar di Loket Pendaftaran Lt. 1 IRJ.');
        }

        return redirect()->route('apm.index', ['identifier' => $patient->rm_number]);
    }

    public function storeCheckIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'polyclinic_id' => ['required', 'exists:polyclinics,id'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'payment_type' => ['required', 'in:umum,bpjs'],
            'referral_number' => ['nullable', 'required_if:payment_type,bpjs', 'string', 'max:60'],
            'fingerprint_verified' => ['nullable', 'boolean'],
            'complaint_initial' => ['nullable', 'string', 'max:255'],
        ], [
            'referral_number.required_if' => 'Pasien BPJS / JKN wajib mencantumkan Nomor Rujukan Faskes atau Surat Kontrol.',
        ]);

        $doctor = Doctor::query()
            ->where('id', $validated['doctor_id'])
            ->where('polyclinic_id', $validated['polyclinic_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $polyclinic = Polyclinic::query()->findOrFail($validated['polyclinic_id']);
        $today = now()->toDateString();

        $existingActive = Registration::query()
            ->whereDate('registration_date', $today)
            ->where('patient_id', $validated['patient_id'])
            ->where('polyclinic_id', $polyclinic->id)
            ->whereIn('status', ['menunggu', 'diperiksa'])
            ->first();

        if ($existingActive) {
            return redirect()->route('apm.ticket', $existingActive)
                ->with('error', 'Anda sudah memiliki antrean aktif di poliklinik tersebut hari ini.');
        }

        if ($validated['payment_type'] === 'bpjs' && ! $request->boolean('fingerprint_verified')) {
            return back()->withInput()->with('error', 'Peserta BPJS / JKN wajib melakukan konfirmasi verifikasi sidik jari (Fingerprint) pada alat pemindai APM.');
        }

        $registration = DB::transaction(function () use ($validated, $polyclinic, $doctor, $today, $request) {
            $queue = Registration::generateNextQueue($polyclinic, $today);
            $isBpjs = $validated['payment_type'] === 'bpjs';

            return Registration::create([
                'registration_number' => Registration::generateRegistrationNumber($today),
                'registration_date' => $today,
                'queue_number' => $queue['queue_number'],
                'queue_code' => $queue['queue_code'],
                'patient_id' => $validated['patient_id'],
                'polyclinic_id' => $polyclinic->id,
                'doctor_id' => $doctor->id,
                'registered_by' => null,
                'registration_channel' => 'apm',
                'payment_type' => $validated['payment_type'],
                'guarantor_notes' => $isBpjs ? 'BPJS Kesehatan (Check-In APM)' : 'Pasien Umum (Check-In APM)',
                'referral_number' => $isBpjs ? trim((string) ($validated['referral_number'] ?? '')) : null,
                'sep_number' => $isBpjs ? Registration::generateSepNumber($today) : null,
                'fingerprint_verified' => $isBpjs ? $request->boolean('fingerprint_verified') : false,
                'complaint_initial' => $validated['complaint_initial'] ?? null,
                'status' => 'menunggu',
            ]);
        });

        return redirect()->route('apm.ticket', $registration);
    }

    public function ticket(Registration $registration): View
    {
        $registration->load(['patient', 'polyclinic', 'doctor']);

        return view('apm.ticket', compact('registration'));
    }
}

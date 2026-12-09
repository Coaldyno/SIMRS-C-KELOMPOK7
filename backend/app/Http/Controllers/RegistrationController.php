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

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->query('date', now()->toDateString());
        $polyclinicId = $request->query('polyclinic_id');
        $status = $request->query('status');
        $paymentType = $request->query('payment_type');

        $registrations = Registration::query()
            ->with(['patient', 'polyclinic', 'doctor', 'registrar', 'prescription', 'billing'])
            ->whereDate('registration_date', $date)
            ->when($polyclinicId, fn ($q) => $q->where('polyclinic_id', $polyclinicId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($paymentType, fn ($q) => $q->where('payment_type', $paymentType))
            ->orderBy('polyclinic_id')
            ->orderBy('queue_number')
            ->get();

        $polyclinics = Polyclinic::query()->where('is_active', true)->orderBy('code')->get();

        $counters = [
            'total' => $registrations->count(),
            'menunggu' => $registrations->where('status', 'menunggu')->count(),
            'diperiksa' => $registrations->where('status', 'diperiksa')->count(),
            'selesai' => $registrations->where('status', 'selesai')->count(),
        ];

        return view('registrations.index', compact(
            'registrations',
            'polyclinics',
            'date',
            'polyclinicId',
            'status',
            'paymentType',
            'counters'
        ));
    }

    public function create(Request $request): View
    {
        $selectedPatient = null;
        if ($request->filled('patient_id')) {
            $selectedPatient = Patient::query()->find($request->integer('patient_id'));
        }

        $patientSearch = trim((string) $request->query('patient_q', ''));
        $searchResults = collect();

        if (! $selectedPatient && $patientSearch !== '') {
            $searchResults = Patient::query()
                ->where('rm_number', 'like', "%{$patientSearch}%")
                ->orWhere('nik', 'like', "%{$patientSearch}%")
                ->orWhere('bpjs_number', 'like', "%{$patientSearch}%")
                ->orWhere('name', 'like', "%{$patientSearch}%")
                ->limit(10)
                ->get();
        } elseif (! $selectedPatient) {
            $searchResults = Patient::query()->orderByDesc('id')->limit(6)->get();
        }

        $polyclinics = Polyclinic::query()
            ->where('is_active', true)
            ->with(['doctors' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('code')
            ->get();

        $nextSepPreview = Registration::generateSepNumber(now()->toDateString());

        return view('registrations.create', compact(
            'selectedPatient',
            'patientSearch',
            'searchResults',
            'polyclinics',
            'nextSepPreview'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'polyclinic_id' => ['required', 'exists:polyclinics,id'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'payment_type' => ['required', 'in:umum,bpjs'],
            'guarantor_notes' => ['nullable', 'string', 'max:100'],
            'referral_number' => ['nullable', 'required_if:payment_type,bpjs', 'string', 'max:60'],
            'sep_number' => ['nullable', 'string', 'max:60'],
            'fingerprint_verified' => ['nullable', 'boolean'],
            'complaint_initial' => ['nullable', 'string', 'max:255'],
        ], [
            'referral_number.required_if' => 'Pendaftaran pasien BPJS / JKN wajib mengisi Nomor Rujukan Faskes 1/2 atau Surat Kontrol.',
        ]);

        $polyclinic = Polyclinic::query()->where('is_active', true)->findOrFail($validated['polyclinic_id']);
        $doctor = Doctor::query()
            ->where('id', $validated['doctor_id'])
            ->where('polyclinic_id', $polyclinic->id)
            ->where('is_active', true)
            ->firstOrFail();

        $today = now()->toDateString();

        $duplicate = Registration::query()
            ->whereDate('registration_date', $today)
            ->where('patient_id', $validated['patient_id'])
            ->where('polyclinic_id', $polyclinic->id)
            ->whereIn('status', ['menunggu', 'diperiksa'])
            ->first();

        if ($duplicate) {
            return redirect()->route('registrations.index')
                ->with('error', "Pasien sudah terdaftar pada antrean aktif {$duplicate->queue_code} di {$polyclinic->name} hari ini.");
        }

        if ($validated['payment_type'] === 'bpjs' && ! $request->boolean('fingerprint_verified')) {
            return back()->withInput()->with('error', 'Pendaftaran BPJS / JKN memerlukan konfirmasi Rekam Sidik Jari (Fingerprint) peserta.');
        }

        $registration = DB::transaction(function () use ($validated, $polyclinic, $doctor, $today, $request) {
            $queue = Registration::generateNextQueue($polyclinic, $today);
            $isBpjs = $validated['payment_type'] === 'bpjs';

            $sepNumber = null;
            if ($isBpjs) {
                $sepNumber = ! empty($validated['sep_number'])
                    ? strtoupper(trim($validated['sep_number']))
                    : Registration::generateSepNumber($today);
            }

            return Registration::create([
                'registration_number' => Registration::generateRegistrationNumber($today),
                'registration_date' => $today,
                'queue_number' => $queue['queue_number'],
                'queue_code' => $queue['queue_code'],
                'patient_id' => $validated['patient_id'],
                'polyclinic_id' => $polyclinic->id,
                'doctor_id' => $doctor->id,
                'registered_by' => $request->user()->id,
                'registration_channel' => 'loket',
                'payment_type' => $validated['payment_type'],
                'guarantor_notes' => ($validated['guarantor_notes'] ?? null) ?: ($isBpjs ? 'BPJS Kesehatan / JKN' : 'Pasien Umum Mandiri'),
                'referral_number' => $isBpjs ? trim((string) ($validated['referral_number'] ?? '')) : null,
                'sep_number' => $sepNumber,
                'fingerprint_verified' => $isBpjs ? $request->boolean('fingerprint_verified') : false,
                'complaint_initial' => $validated['complaint_initial'] ?? null,
                'status' => 'menunggu',
            ]);
        });

        return redirect()->route('registrations.index')
            ->with('success', "Registrasi berhasil disimpan. Nomor Antrean {$registration->queue_code} ({$polyclinic->name}) berstatus MENUNGGU.");
    }

    public function print(Registration $registration): View
    {
        $registration->load(['patient', 'polyclinic', 'doctor', 'registrar']);

        return view('registrations.print', compact('registration'));
    }

    public function cancel(Registration $registration): RedirectResponse
    {
        if ($registration->status !== 'menunggu') {
            return back()->with('error', 'Hanya antrean berstatus menunggu yang dapat dibatalkan.');
        }

        $registration->update(['status' => 'batal']);

        return redirect()->route('registrations.index')
            ->with('success', "Antrean {$registration->queue_code} telah dibatalkan.");
    }
}

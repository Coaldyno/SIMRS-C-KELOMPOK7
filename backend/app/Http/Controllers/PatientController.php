<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $patients = Patient::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('rm_number', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('bpjs_number', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->withCount('registrations')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('patients.index', compact('patients', 'search'));
    }

    public function create(): View
    {
        $nextRmPreview = Patient::generateNextRmNumber();

        return view('patients.create', compact('nextRmPreview'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'digits:16', 'unique:patients,nik'],
            'kk_number' => ['nullable', 'digits:16'],
            'bpjs_number' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'blood_type' => ['nullable', 'in:A,B,AB,O'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['required', 'string', 'max:500'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'proceed_to_registration' => ['nullable', 'boolean'],
        ], [
            'nik.digits' => 'NIK KTP harus terdiri dari tepat 16 digit angka.',
            'nik.unique' => 'NIK KTP tersebut sudah terdaftar pada Master Pasien.',
            'kk_number.digits' => 'Nomor Kartu Keluarga harus terdiri dari 16 digit angka.',
        ]);

        $patient = DB::transaction(function () use ($validated) {
            return Patient::create([
                'rm_number' => Patient::generateNextRmNumber(),
                'nik' => $validated['nik'],
                'kk_number' => $validated['kk_number'] ?? null,
                'bpjs_number' => ! empty($validated['bpjs_number']) ? trim($validated['bpjs_number']) : null,
                'name' => $validated['name'],
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'] ?? null,
                'birth_date' => $validated['birth_date'],
                'blood_type' => $validated['blood_type'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'],
                'allergies' => $validated['allergies'] ?? null,
            ]);
        });

        if ($request->boolean('proceed_to_registration')) {
            return redirect()->route('registrations.create', ['patient_id' => $patient->id])
                ->with('success', "Pasien baru {$patient->name} berhasil diterbitkan Nomor RM {$patient->rm_number}. Silakan pilih Poliklinik tujuan.");
        }

        return redirect()->route('patients.show', $patient)
            ->with('success', "Data pasien baru berhasil disimpan dengan Nomor Rekam Medis {$patient->rm_number}.");
    }

    public function show(Patient $patient): View
    {
        $patient->load([
            'registrations' => fn ($q) => $q->with(['polyclinic', 'doctor', 'medicalRecord', 'billing'])->orderByDesc('registration_date')->orderByDesc('id'),
        ]);

        return view('patients.show', compact('patient'));
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'digits:16', Rule::unique('patients', 'nik')->ignore($patient->id)],
            'kk_number' => ['nullable', 'digits:16'],
            'bpjs_number' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'blood_type' => ['nullable', 'in:A,B,AB,O'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['required', 'string', 'max:500'],
            'allergies' => ['nullable', 'string', 'max:500'],
        ]);

        $patient->update($validated);

        return redirect()->route('patients.show', $patient)
            ->with('success', "Biodata rekam medis {$patient->rm_number} berhasil diperbarui.");
    }
}

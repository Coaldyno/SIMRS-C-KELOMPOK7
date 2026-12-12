<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\Polyclinic;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasterController extends Controller
{
    public function polyclinics(Request $request): View
    {
        $editPolyclinic = $request->filled('edit')
            ? Polyclinic::query()->find($request->integer('edit'))
            : null;

        $polyclinics = Polyclinic::query()
            ->withCount('doctors')
            ->orderBy('code')
            ->get();

        return view('master.polyclinics', compact('polyclinics', 'editPolyclinic'));
    }

    public function storePolyclinic(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:polyclinics,code'],
            'queue_prefix' => ['required', 'string', 'max:5'],
            'name' => ['required', 'string', 'max:120'],
            'room_location' => ['nullable', 'string', 'max:120'],
            'registration_fee' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['queue_prefix'] = strtoupper(trim($validated['queue_prefix']));
        $validated['is_active'] = $request->boolean('is_active', true);

        Polyclinic::create($validated);

        return redirect()->route('master.polyclinics.index')
            ->with('success', "Master Poliklinik {$validated['name']} berhasil ditambahkan.");
    }

    public function updatePolyclinic(Request $request, Polyclinic $polyclinic): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('polyclinics', 'code')->ignore($polyclinic->id)],
            'queue_prefix' => ['required', 'string', 'max:5'],
            'name' => ['required', 'string', 'max:120'],
            'room_location' => ['nullable', 'string', 'max:120'],
            'registration_fee' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['queue_prefix'] = strtoupper(trim($validated['queue_prefix']));
        $validated['is_active'] = $request->boolean('is_active');

        $polyclinic->update($validated);

        return redirect()->route('master.polyclinics.index')
            ->with('success', "Data Poliklinik {$polyclinic->name} berhasil diperbarui.");
    }

    public function destroyPolyclinic(Polyclinic $polyclinic): RedirectResponse
    {
        if ($polyclinic->doctors()->exists() || $polyclinic->registrations()->exists()) {
            $polyclinic->update(['is_active' => false]);

            return redirect()->route('master.polyclinics.index')
                ->with('success', "Poliklinik {$polyclinic->name} memiliki riwayat relasi sehingga dinonaktifkan.");
        }

        $polyclinic->delete();

        return redirect()->route('master.polyclinics.index')
            ->with('success', 'Data Poliklinik berhasil dihapus.');
    }

    public function doctors(Request $request): View
    {
        $editDoctor = $request->filled('edit')
            ? Doctor::query()->find($request->integer('edit'))
            : null;

        $doctors = Doctor::query()
            ->with('polyclinic')
            ->orderBy('polyclinic_id')
            ->orderBy('name')
            ->get();

        $polyclinics = Polyclinic::query()->where('is_active', true)->orderBy('name')->get();
        $doctorUsers = User::query()
            ->where('role', 'dokter')
            ->where(function ($query) use ($editDoctor) {
                $query->whereDoesntHave('doctor');
                if ($editDoctor?->user_id) {
                    $query->orWhere('id', $editDoctor->user_id);
                }
            })
            ->orderBy('name')
            ->get();

        return view('master.doctors', compact('doctors', 'polyclinics', 'doctorUsers', 'editDoctor'));
    }

    public function storeDoctor(Request $request): RedirectResponse
    {
        $doctor = new Doctor;
        $this->saveDoctor($doctor, $this->validateDoctor($request));

        return redirect()->route('master.doctors.index')
            ->with('success', "Data Dokter {$doctor->name} berhasil ditambahkan.");
    }

    public function updateDoctor(Request $request, Doctor $doctor): RedirectResponse
    {
        $this->saveDoctor($doctor, $this->validateDoctor($request, $doctor));

        return redirect()->route('master.doctors.index')
            ->with('success', "Data Dokter {$doctor->name} berhasil diperbarui.");
    }

    private function validateDoctor(Request $request, ?Doctor $doctor = null): array
    {
        $validated = $request->validate([
            'polyclinic_id' => ['required', 'exists:polyclinics,id'],
            'user_id' => [
                'bail', 'nullable', 'integer',
                Rule::exists(User::class, 'id')->where('role', 'dokter'),
                Rule::unique(Doctor::class, 'user_id')->ignore($doctor?->id),
            ],
            'sip_number' => ['required', 'string', 'max:60', Rule::unique(Doctor::class, 'sip_number')->ignore($doctor?->id)],
            'name' => ['required', 'string', 'max:150'],
            'specialization' => ['required', 'string', 'max:120'],
            'consultation_fee' => ['required', 'numeric', 'min:0'],
            'schedule_notes' => ['nullable', 'string', 'max:180'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'user_id.exists' => 'Pilih akun dengan peran Dokter Pemeriksa.',
            'user_id.unique' => 'Akun login ini sudah tertaut ke profil dokter lain.',
        ]);

        $validated['is_active'] = $request->boolean('is_active', $doctor === null);

        return $validated;
    }

    private function saveDoctor(Doctor $doctor, array $validated): void
    {
        try {
            $doctor->fill($validated)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['user_id' => 'Akun login atau nomor SIP sudah digunakan.']);
        }
    }

    public function destroyDoctor(Doctor $doctor): RedirectResponse
    {
        if ($doctor->registrations()->exists() || $doctor->medicalRecords()->exists()) {
            $doctor->update(['is_active' => false]);

            return redirect()->route('master.doctors.index')
                ->with('success', "Dokter {$doctor->name} memiliki riwayat pelayanan sehingga statusnya dinonaktifkan.");
        }

        $doctor->delete();

        return redirect()->route('master.doctors.index')
            ->with('success', 'Data Dokter berhasil dihapus.');
    }

    public function medicines(Request $request): View
    {
        $editMedicine = $request->filled('edit')
            ? Medicine::query()->find($request->integer('edit'))
            : null;

        $medicines = Medicine::query()->orderBy('code')->paginate(30)->withQueryString();

        return view('master.medicines', compact('medicines', 'editMedicine'));
    }

    public function storeMedicine(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:medicines,code'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active', true);

        Medicine::create($validated + ['stock' => 0]);

        return redirect()->route('master.medicines.index')
            ->with('success', "Obat {$validated['name']} berhasil ditambahkan ke master farmasi.");
    }

    public function updateMedicine(Request $request, Medicine $medicine): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('medicines', 'code')->ignore($medicine->id)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active');

        $medicine->update($validated);

        return redirect()->route('master.medicines.index')
            ->with('success', "Data Obat {$medicine->name} berhasil diperbarui.");
    }
}

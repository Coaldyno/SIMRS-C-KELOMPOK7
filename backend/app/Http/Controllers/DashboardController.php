<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Prescription;
use App\Models\Registration;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        $todayRegistrations = Registration::query()
            ->with(['patient', 'polyclinic', 'doctor', 'prescription', 'billing'])
            ->whereDate('registration_date', $today)
            ->orderByDesc('id')
            ->get();

        $stats = [
            'total_patients' => Patient::query()->count(),
            'today_visits' => $todayRegistrations->count(),
            'waiting_poli' => $todayRegistrations->where('status', 'menunggu')->count(),
            'in_progress_poli' => $todayRegistrations->where('status', 'diperiksa')->count(),
            'waiting_pharmacy' => Prescription::query()
                ->whereHas('registration', fn ($q) => $q->whereDate('registration_date', $today))
                ->whereIn('status', ['menunggu', 'ditelaah'])
                ->count(),
            'pending_billing' => Billing::query()
                ->whereHas('registration', fn ($q) => $q->whereDate('registration_date', $today)->where('status', 'selesai'))
                ->where('status', 'belum_selesai')
                ->count(),
            'completed_billing' => Billing::query()
                ->whereHas('registration', fn ($q) => $q->whereDate('registration_date', $today))
                ->whereIn('status', ['lunas', 'klaim_terverifikasi'])
                ->count(),
        ];

        $polyclinicSummary = Polyclinic::query()
            ->where('is_active', true)
            ->withCount([
                'registrations as today_count' => fn ($q) => $q->whereDate('registration_date', $today),
                'registrations as waiting_count' => fn ($q) => $q->whereDate('registration_date', $today)->where('status', 'menunggu'),
                'registrations as done_count' => fn ($q) => $q->whereDate('registration_date', $today)->where('status', 'selesai'),
            ])
            ->orderBy('code')
            ->get();

        return view('dashboard', compact('stats', 'polyclinicSummary', 'todayRegistrations', 'today'));
    }
}

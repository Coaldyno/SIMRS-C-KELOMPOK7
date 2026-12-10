<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterAndUserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        $users = [
            [
                'username' => 'admin',
                'name' => 'Aulia (Admin & Master Data)',
                'email' => 'aulia.admin@rsudsehatsentosa.id',
                'role' => 'admin',
            ],
            [
                'username' => 'loket',
                'name' => 'Zaka (Petugas Loket IRJ)',
                'email' => 'zaka.loket@rsudsehatsentosa.id',
                'role' => 'loket',
            ],
            [
                'username' => 'perawat',
                'name' => 'Ns. Agnes, S.Kep (Perawat Poli)',
                'email' => 'agnes.perawat@rsudsehatsentosa.id',
                'role' => 'perawat',
            ],
            [
                'username' => 'dokter',
                'name' => 'dr. Hendra Wijaya, Sp.PD',
                'email' => 'hendra.sppd@rsudsehatsentosa.id',
                'role' => 'dokter',
            ],
            [
                'username' => 'dokter.umum',
                'name' => 'dr. Ratna Sari',
                'email' => 'ratna.umum@rsudsehatsentosa.id',
                'role' => 'dokter',
            ],
            [
                'username' => 'farmasi',
                'name' => 'apt. Audrey, S.Farm (Farmasi IRJ)',
                'email' => 'audrey.farmasi@rsudsehatsentosa.id',
                'role' => 'farmasi',
            ],
            [
                'username' => 'kasir',
                'name' => 'Dino (Kasir & Klaim JKN)',
                'email' => 'dino.kasir@rsudsehatsentosa.id',
                'role' => 'kasir',
            ],
        ];

        $userMap = [];
        foreach ($users as $u) {
            $userMap[$u['username']] = User::updateOrCreate(
                ['username' => $u['username']],
                $u + ['is_active' => true, 'password' => $defaultPassword]
            );
        }

        $polyclinicsData = [
            ['code' => 'POLI-UMUM', 'queue_prefix' => 'A', 'name' => 'Poliklinik Umum', 'room_location' => 'Lt. 1 Gedung IRJ - R.101', 'registration_fee' => 25000],
            ['code' => 'POLI-PDL', 'queue_prefix' => 'B', 'name' => 'Poliklinik Penyakit Dalam', 'room_location' => 'Lt. 1 Gedung IRJ - R.102', 'registration_fee' => 35000],
            ['code' => 'POLI-ANAK', 'queue_prefix' => 'C', 'name' => 'Poliklinik Kesehatan Anak', 'room_location' => 'Lt. 1 Gedung IRJ - R.103', 'registration_fee' => 35000],
            ['code' => 'POLI-GIGI', 'queue_prefix' => 'D', 'name' => 'Poliklinik Gigi & Mulut', 'room_location' => 'Lt. 1 Gedung IRJ - R.104', 'registration_fee' => 30000],
            ['code' => 'POLI-JTG', 'queue_prefix' => 'E', 'name' => 'Poliklinik Jantung & Pembuluh Darah', 'room_location' => 'Lt. 2 Gedung IRJ - R.201', 'registration_fee' => 40000],
        ];

        $polyclinics = [];
        foreach ($polyclinicsData as $item) {
            $polyclinics[$item['code']] = Polyclinic::updateOrCreate(
                ['code' => $item['code']],
                $item + ['is_active' => true]
            );
        }

        $doctorsData = [
            ['sip_number' => '503/SIP.DOK/001/2026', 'user_id' => $userMap['dokter.umum']->id, 'polyclinic_id' => $polyclinics['POLI-UMUM']->id, 'name' => 'dr. Ratna Sari', 'specialization' => 'Dokter Umum', 'consultation_fee' => 60000, 'schedule_notes' => 'Senin - Sabtu, 08:00 - 14:00'],
            ['sip_number' => '503/SIP.DOK/002/2026', 'user_id' => null, 'polyclinic_id' => $polyclinics['POLI-UMUM']->id, 'name' => 'dr. Bagus Prakoso', 'specialization' => 'Dokter Umum', 'consultation_fee' => 60000, 'schedule_notes' => 'Senin - Jumat, 13:00 - 17:00'],
            ['sip_number' => '503/SIP.DOK/003/2026', 'user_id' => $userMap['dokter']->id, 'polyclinic_id' => $polyclinics['POLI-PDL']->id, 'name' => 'dr. Hendra Wijaya, Sp.PD', 'specialization' => 'Spesialis Penyakit Dalam', 'consultation_fee' => 125000, 'schedule_notes' => 'Senin - Jumat, 08:30 - 13:30'],
            ['sip_number' => '503/SIP.DOK/004/2026', 'user_id' => null, 'polyclinic_id' => $polyclinics['POLI-ANAK']->id, 'name' => 'dr. Clara Kusuma, Sp.A', 'specialization' => 'Spesialis Anak', 'consultation_fee' => 125000, 'schedule_notes' => 'Senin - Sabtu, 09:00 - 14:00'],
            ['sip_number' => '503/SIP.DOK/005/2026', 'user_id' => null, 'polyclinic_id' => $polyclinics['POLI-GIGI']->id, 'name' => 'drg. Dimas Aditya, Sp.KG', 'specialization' => 'Spesialis Konservasi Gigi', 'consultation_fee' => 110000, 'schedule_notes' => 'Selasa - Sabtu, 08:00 - 13:00'],
            ['sip_number' => '503/SIP.DOK/006/2026', 'user_id' => null, 'polyclinic_id' => $polyclinics['POLI-JTG']->id, 'name' => 'dr. Farhan Akbar, Sp.JP', 'specialization' => 'Spesialis Jantung & Pembuluh Darah', 'consultation_fee' => 150000, 'schedule_notes' => 'Senin, Rabu, Jumat, 09:00 - 13:00'],
        ];

        foreach ($doctorsData as $doc) {
            Doctor::updateOrCreate(
                ['sip_number' => $doc['sip_number']],
                $doc + ['is_active' => true]
            );
        }
    }
}

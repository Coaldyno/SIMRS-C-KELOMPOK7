<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

class PatientDirectorySeeder extends Seeder
{
    public function run(): void
    {
        $patientsData = [
            [
                'rm_number' => 'RM-2026-0001',
                'nik' => '3578011405800001',
                'kk_number' => '3578010101100001',
                'bpjs_number' => '0001458923001',
                'name' => 'Budi Santoso',
                'gender' => 'L',
                'birth_place' => 'Surabaya',
                'birth_date' => '1980-05-14',
                'blood_type' => 'O',
                'phone' => '081234567801',
                'address' => 'Jl. Dharmawangsa No. 42, Kec. Gubeng, Surabaya',
                'allergies' => 'Alergi Antibiotik Golongan Penisilin (Amoxicillin)',
            ],
            [
                'rm_number' => 'RM-2026-0002',
                'nik' => '3578025208920002',
                'kk_number' => '3578020505150002',
                'bpjs_number' => null,
                'name' => 'Siti Aminah',
                'gender' => 'P',
                'birth_place' => 'Sidoarjo',
                'birth_date' => '1992-08-12',
                'blood_type' => 'A',
                'phone' => '081355667788',
                'address' => 'Perum Griya Asri Blok C-12, Waru, Sidoarjo',
                'allergies' => null,
            ],
            [
                'rm_number' => 'RM-2026-0003',
                'nik' => '3578032111680003',
                'kk_number' => '3578030203050003',
                'bpjs_number' => '0001458923099',
                'name' => 'H. Bambang Suryono',
                'gender' => 'L',
                'birth_place' => 'Malang',
                'birth_date' => '1968-11-21',
                'blood_type' => 'B',
                'phone' => '081299887711',
                'address' => 'Jl. Ketintang Baru IV No. 18, Wonokromo, Surabaya',
                'allergies' => null,
            ],
            [
                'rm_number' => 'RM-2026-0004',
                'nik' => '3578046403010004',
                'kk_number' => '3578041109220004',
                'bpjs_number' => null,
                'name' => 'Nadia Maharani',
                'gender' => 'P',
                'birth_place' => 'Gresik',
                'birth_date' => '2001-03-24',
                'blood_type' => 'AB',
                'phone' => '085733221144',
                'address' => 'Jl. Raya Manyar Kertoarjo No. 89, Surabaya',
                'allergies' => 'NSAID dosis tinggi (Ibuprofen)',
            ],
            [
                'rm_number' => 'RM-2026-0005',
                'nik' => '3578051907750005',
                'kk_number' => '3578050908080005',
                'bpjs_number' => '0001458923455',
                'name' => 'Agus Setiawan',
                'gender' => 'L',
                'birth_place' => 'Lamongan',
                'birth_date' => '1975-07-19',
                'blood_type' => 'O',
                'phone' => '082144556677',
                'address' => 'Jl. Rungkut Industri Kidul No. 15, Surabaya',
                'allergies' => null,
            ],
        ];

        foreach ($patientsData as $pat) {
            Patient::updateOrCreate(['rm_number' => $pat['rm_number']], $pat);
        }

        $this->seedInitialRegistrations();
    }

    public function seedInitialRegistrations(): void
    {
        if (
            ! class_exists(Registration::class)
            || ! class_exists(Polyclinic::class)
            || ! class_exists(Doctor::class)
            || Registration::query()->count() > 0
        ) {
            return;
        }

        $loket = class_exists(User::class) ? User::query()->where('username', 'loket')->first() : null;
        $poliUmum = Polyclinic::query()->where('code', 'POLI-UMUM')->first();
        $poliPdl = Polyclinic::query()->where('code', 'POLI-PDL')->first();
        $drRatna = Doctor::query()->where('sip_number', '503/SIP.DOK/001/2026')->first();
        $drHendra = Doctor::query()->where('sip_number', '503/SIP.DOK/003/2026')->first();

        $p1 = Patient::query()->where('rm_number', 'RM-2026-0001')->first();
        $p2 = Patient::query()->where('rm_number', 'RM-2026-0002')->first();
        $p3 = Patient::query()->where('rm_number', 'RM-2026-0003')->first();
        $p4 = Patient::query()->where('rm_number', 'RM-2026-0004')->first();

        if (! $poliUmum || ! $poliPdl || ! $drRatna || ! $drHendra || ! $p1 || ! $p2 || ! $p3 || ! $p4) {
            return;
        }

        $today = now()->toDateString();
        $compact = str_replace('-', '', $today);

        Registration::create([
            'registration_number' => "REG-{$compact}-0001",
            'registration_date' => $today,
            'queue_number' => 1,
            'queue_code' => 'A-001',
            'patient_id' => $p2->id,
            'polyclinic_id' => $poliUmum->id,
            'doctor_id' => $drRatna->id,
            'registered_by' => $loket?->id,
            'registration_channel' => 'loket',
            'payment_type' => 'umum',
            'guarantor_notes' => 'Pasien Mandiri',
            'complaint_initial' => 'Demam dan batuk berdahak 3 hari',
            'status' => 'selesai',
            'called_at' => now()->subMinutes(50),
            'completed_at' => now()->subMinutes(30),
        ]);

        Registration::create([
            'registration_number' => "REG-{$compact}-0002",
            'registration_date' => $today,
            'queue_number' => 1,
            'queue_code' => 'B-001',
            'patient_id' => $p1->id,
            'polyclinic_id' => $poliPdl->id,
            'doctor_id' => $drHendra->id,
            'registered_by' => null,
            'registration_channel' => 'apm',
            'payment_type' => 'bpjs',
            'guarantor_notes' => 'BPJS Kesehatan JKN',
            'referral_number' => '130104011226P000124',
            'sep_number' => '0123R0011226V000001',
            'fingerprint_verified' => true,
            'complaint_initial' => 'Kontrol rutin tekanan darah tinggi & tengkuk terasa berat',
            'status' => 'selesai',
            'called_at' => now()->subMinutes(35),
            'completed_at' => now()->subMinutes(12),
        ]);

        Registration::create([
            'registration_number' => "REG-{$compact}-0003",
            'registration_date' => $today,
            'queue_number' => 2,
            'queue_code' => 'B-002',
            'patient_id' => $p3->id,
            'polyclinic_id' => $poliPdl->id,
            'doctor_id' => $drHendra->id,
            'registered_by' => $loket?->id,
            'registration_channel' => 'loket',
            'payment_type' => 'bpjs',
            'guarantor_notes' => 'BPJS Kesehatan Mandiri',
            'referral_number' => '130104011226P000188',
            'sep_number' => '0123R0011226V000002',
            'fingerprint_verified' => true,
            'complaint_initial' => 'Konsultasi hasil cek gula darah puasa',
            'status' => 'selesai',
            'called_at' => now()->subMinutes(25),
            'completed_at' => now()->subMinutes(8),
        ]);

        Registration::create([
            'registration_number' => "REG-{$compact}-0004",
            'registration_date' => $today,
            'queue_number' => 2,
            'queue_code' => 'A-002',
            'patient_id' => $p4->id,
            'polyclinic_id' => $poliUmum->id,
            'doctor_id' => $drRatna->id,
            'registered_by' => $loket?->id,
            'registration_channel' => 'loket',
            'payment_type' => 'umum',
            'guarantor_notes' => 'Pasien Umum',
            'complaint_initial' => 'Nyeri ulu hati dan mual sejak kemarin malam',
            'status' => 'menunggu',
        ]);
    }
}

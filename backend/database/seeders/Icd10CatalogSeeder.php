<?php

namespace Database\Seeders;

use App\Models\Billing;
use App\Models\Icd10Code;
use App\Models\MedicalRecord;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

class Icd10CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $icd10Data = [
            ['code' => 'A01.0', 'name_id' => 'Demam Tifoid (Tifus Abdominalis)', 'name_en' => 'Typhoid fever'],
            ['code' => 'A09', 'name_id' => 'Gastroenteritis & Kolitis Infeksi (Diare Akut)', 'name_en' => 'Infectious gastroenteritis and colitis'],
            ['code' => 'A15.0', 'name_id' => 'Tuberkulosis Paru Terkonfirmasi Bakteriologis', 'name_en' => 'Tuberculosis of lung'],
            ['code' => 'A91', 'name_id' => 'Demam Berdarah Dengue (DBD)', 'name_en' => 'Dengue haemorrhagic fever'],
            ['code' => 'B34.9', 'name_id' => 'Infeksi Virus Tidak Spesifik', 'name_en' => 'Viral infection, unspecified'],
            ['code' => 'D50.9', 'name_id' => 'Anemia Defisiensi Besi', 'name_en' => 'Iron deficiency anaemia, unspecified'],
            ['code' => 'E11.9', 'name_id' => 'Diabetes Melitus Tipe 2 tanpa komplikasi', 'name_en' => 'Type 2 diabetes mellitus without complications'],
            ['code' => 'E11.6', 'name_id' => 'Diabetes Melitus Tipe 2 dengan komplikasi spesifik', 'name_en' => 'Type 2 diabetes mellitus with other specified complications'],
            ['code' => 'E66.9', 'name_id' => 'Obesitas tidak spesifik', 'name_en' => 'Obesity, unspecified'],
            ['code' => 'E78.0', 'name_id' => 'Hiperkolesterolemia Murni', 'name_en' => 'Pure hypercholesterolaemia'],
            ['code' => 'E78.5', 'name_id' => 'Hiperlipidemia (Dislipidemia)', 'name_en' => 'Hyperlipidaemia, unspecified'],
            ['code' => 'E79.0', 'name_id' => 'Hiperurisemia tanpa tanda artritis (Asam Urat)', 'name_en' => 'Hyperuricaemia without signs of inflammatory arthritis'],
            ['code' => 'G43.9', 'name_id' => 'Migrain tidak spesifik', 'name_en' => 'Migraine, unspecified'],
            ['code' => 'G44.2', 'name_id' => 'Nyeri Kepala Tipe Tegang (Tension-Type Headache)', 'name_en' => 'Tension-type headache'],
            ['code' => 'H10.9', 'name_id' => 'Konjungtivitis tidak spesifik', 'name_en' => 'Conjunctivitis, unspecified'],
            ['code' => 'H66.9', 'name_id' => 'Otitis Media tidak spesifik', 'name_en' => 'Otitis media, unspecified'],
            ['code' => 'H81.1', 'name_id' => 'Vertigo Posisional Paroksismal Jinak (BPPV)', 'name_en' => 'Benign paroxysmal vertigo'],
            ['code' => 'I10', 'name_id' => 'Hipertensi Esensial (Primer)', 'name_en' => 'Essential (primary) hypertension'],
            ['code' => 'I11.9', 'name_id' => 'Penyakit Jantung Hipertensi tanpa gagal jantung', 'name_en' => 'Hypertensive heart disease without heart failure'],
            ['code' => 'I20.9', 'name_id' => 'Angina Pektoris tidak spesifik', 'name_en' => 'Angina pectoris, unspecified'],
            ['code' => 'I25.1', 'name_id' => 'Penyakit Jantung Koroner Aterosklerotik', 'name_en' => 'Atherosclerotic heart disease'],
            ['code' => 'I50.9', 'name_id' => 'Gagal Jantung Kongestif (CHF)', 'name_en' => 'Heart failure, unspecified'],
            ['code' => 'J00', 'name_id' => 'Nasofaringitis Akut (Common Cold / Pilek)', 'name_en' => 'Acute nasopharyngitis'],
            ['code' => 'J02.9', 'name_id' => 'Faringitis Akut tidak spesifik', 'name_en' => 'Acute pharyngitis, unspecified'],
            ['code' => 'J03.9', 'name_id' => 'Tonsilitis Akut tidak spesifik', 'name_en' => 'Acute tonsillitis, unspecified'],
            ['code' => 'J06.9', 'name_id' => 'Infeksi Saluran Pernapasan Akut (ISPA) tidak spesifik', 'name_en' => 'Acute upper respiratory infection, unspecified'],
            ['code' => 'J18.9', 'name_id' => 'Bronkopneumonia / Pneumonia tidak spesifik', 'name_en' => 'Pneumonia, unspecified'],
            ['code' => 'J20.9', 'name_id' => 'Bronkitis Akut tidak spesifik', 'name_en' => 'Acute bronchitis, unspecified'],
            ['code' => 'J30.4', 'name_id' => 'Rinitis Alergi tidak spesifik', 'name_en' => 'Allergic rhinitis, unspecified'],
            ['code' => 'J45.9', 'name_id' => 'Asma Bronkial tidak spesifik', 'name_en' => 'Asthma, unspecified'],
            ['code' => 'K02.9', 'name_id' => 'Karies Gigi tidak spesifik', 'name_en' => 'Dental caries, unspecified'],
            ['code' => 'K04.0', 'name_id' => 'Pulpitis (Radang Pulpa Gigi)', 'name_en' => 'Pulpitis'],
            ['code' => 'K04.7', 'name_id' => 'Abses Periapikal tanpa sinus', 'name_en' => 'Periapical abscess without sinus'],
            ['code' => 'K05.0', 'name_id' => 'Gingivitis Akut (Radang Gusi)', 'name_en' => 'Acute gingivitis'],
            ['code' => 'K21.9', 'name_id' => 'Penyakit Refluks Gastroesofageal (GERD)', 'name_en' => 'Gastro-oesophageal reflux disease'],
            ['code' => 'K29.7', 'name_id' => 'Gastritis tidak spesifik (Dispepsia/Maag)', 'name_en' => 'Gastritis, unspecified'],
            ['code' => 'K30', 'name_id' => 'Dispepsia Fungsional', 'name_en' => 'Functional dyspepsia'],
            ['code' => 'L20.9', 'name_id' => 'Dermatitis Atopik', 'name_en' => 'Atopic dermatitis, unspecified'],
            ['code' => 'L23.9', 'name_id' => 'Dermatitis Kontak Alergi', 'name_en' => 'Allergic contact dermatitis'],
            ['code' => 'L50.9', 'name_id' => 'Urtikaria (Biduran)', 'name_en' => 'Urticaria, unspecified'],
            ['code' => 'M10.9', 'name_id' => 'Artritis Gout', 'name_en' => 'Gout, unspecified'],
            ['code' => 'M17.9', 'name_id' => 'Osteoartritis Lutut (Gonartrosis)', 'name_en' => 'Gonarthrosis, unspecified'],
            ['code' => 'M54.5', 'name_id' => 'Nyeri Punggung Bawah (Low Back Pain / LBP)', 'name_en' => 'Low back pain'],
            ['code' => 'M79.1', 'name_id' => 'Mialgia (Nyeri Otot)', 'name_en' => 'Myalgia'],
            ['code' => 'N39.0', 'name_id' => 'Infeksi Saluran Kemih (ISK)', 'name_en' => 'Urinary tract infection, site not specified'],
            ['code' => 'O80.0', 'name_id' => 'Kontrol Kehamilan & Persalinan Normal', 'name_en' => 'Spontaneous vertex delivery follow-up'],
            ['code' => 'R10.4', 'name_id' => 'Nyeri Abdomen Lainnya (Kolik Abdomen)', 'name_en' => 'Other and unspecified abdominal pain'],
            ['code' => 'R50.9', 'name_id' => 'Demam (Febris) tidak spesifik', 'name_en' => 'Fever, unspecified'],
            ['code' => 'R51', 'name_id' => 'Sefalgia (Sakit Kepala)', 'name_en' => 'Headache'],
            ['code' => 'Z00.0', 'name_id' => 'Pemeriksaan Kesehatan Umum (Medical Check-Up)', 'name_en' => 'General medical examination'],
            ['code' => 'Z34.0', 'name_id' => 'Pengawasan Kehamilan Normal Pertama (ANC)', 'name_en' => 'Supervision of normal first pregnancy'],
        ];

        foreach ($icd10Data as $icd) {
            Icd10Code::updateOrCreate(['code' => $icd['code']], $icd);
        }
    }

    public function seedDemoMedicalRecords(): void
    {
        if (! class_exists(MedicalRecord::class) || ! class_exists(Registration::class) || MedicalRecord::query()->count() > 0) {
            return;
        }

        $compact = str_replace('-', '', now()->toDateString());
        $perawat = class_exists(User::class) ? User::query()->where('username', 'perawat')->first() : null;

        $reg1 = Registration::query()->where('registration_number', "REG-{$compact}-0001")->first();
        if ($reg1) {
            MedicalRecord::create([
                'registration_id' => $reg1->id,
                'patient_id' => $reg1->patient_id,
                'doctor_id' => $reg1->doctor_id,
                'nurse_id' => $perawat?->id,
                'blood_pressure' => '118/76',
                'temperature' => 38.1,
                'weight' => 56.0,
                'height' => 160.0,
                'pulse' => 88,
                'respiratory_rate' => 20,
                'nurse_notes' => 'Pasien tampak lemas ringan, mukosa faring hiperemis.',
                'ttv_recorded_at' => now()->subMinutes(48),
                'subjective' => 'Demam naik turun sejak 3 hari disertai batuk berdahak dan nyeri tenggorokan.',
                'objective' => 'KU cukup, kompos mentis, faring hiperemis (+), tonsil T1-T1, ronki (-/-).',
                'icd10_code' => 'J06.9',
                'diagnosis_name' => 'Infeksi Saluran Pernapasan Akut (ISPA) tidak spesifik',
                'plan' => 'Terapi simtomatik antipiretik & mukolitik, istirahat cukup, hidrasi hangat.',
                'follow_up_type' => 'selesai_layanan',
                'has_prescription' => true,
                'examined_at' => now()->subMinutes(30),
            ]);
        }

        $reg2 = Registration::query()->where('registration_number', "REG-{$compact}-0002")->first();
        if ($reg2) {
            MedicalRecord::create([
                'registration_id' => $reg2->id,
                'patient_id' => $reg2->patient_id,
                'doctor_id' => $reg2->doctor_id,
                'nurse_id' => $perawat?->id,
                'blood_pressure' => '154/94',
                'temperature' => 36.6,
                'weight' => 72.5,
                'height' => 168.0,
                'pulse' => 84,
                'respiratory_rate' => 18,
                'nurse_notes' => 'Perhatian: riwayat alergi Amoxicillin.',
                'ttv_recorded_at' => now()->subMinutes(32),
                'subjective' => 'Pasien kontrol rutin hipertensi, mengeluh tengkuk kaku sejak 2 hari terakhir.',
                'objective' => 'TD 154/94 mmHg, cor S1S2 tunggal reguler, pulmo vesikuler (+/+), edema ekstremitas (-).',
                'icd10_code' => 'I10',
                'diagnosis_name' => 'Hipertensi Esensial (Primer)',
                'plan' => 'Lanjutkan Amlodipine 10 mg 1x1 malam, diet rendah garam, kontrol ulang 1 bulan.',
                'follow_up_type' => 'kontrol_ulang',
                'follow_up_date' => now()->addDays(30)->toDateString(),
                'control_letter_number' => 'SKDP/2026/12/0001',
                'has_prescription' => true,
                'examined_at' => now()->subMinutes(12),
            ]);
        }

        $reg3 = Registration::query()->where('registration_number', "REG-{$compact}-0003")->first();
        if ($reg3) {
            MedicalRecord::create([
                'registration_id' => $reg3->id,
                'patient_id' => $reg3->patient_id,
                'doctor_id' => $reg3->doctor_id,
                'nurse_id' => $perawat?->id,
                'blood_pressure' => '124/80',
                'temperature' => 36.5,
                'weight' => 68.0,
                'height' => 165.0,
                'pulse' => 76,
                'respiratory_rate' => 18,
                'nurse_notes' => 'GDP 112 mg/dL terkontrol baik.',
                'ttv_recorded_at' => now()->subMinutes(22),
                'subjective' => 'Tidak ada keluhan akut, membawa hasil lab GDP terkontrol dan stok obat masih cukup.',
                'objective' => 'KU baik, TD 124/80 mmHg, neuropati perifer (-).',
                'icd10_code' => 'E11.9',
                'diagnosis_name' => 'Diabetes Melitus Tipe 2 tanpa komplikasi',
                'plan' => 'Edukasi pengaturan pola makan & olahraga teratur, tanpa tambahan obat hari ini.',
                'follow_up_type' => 'selesai_layanan',
                'has_prescription' => false,
                'examined_at' => now()->subMinutes(8),
            ]);

            if (class_exists(Billing::class)) {
                Billing::syncFromRegistration($reg3);
            }
        }
    }
}

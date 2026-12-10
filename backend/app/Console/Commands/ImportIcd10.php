<?php

namespace App\Console\Commands;

use App\Models\Icd10Code;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SplFileObject;

class ImportIcd10 extends Command
{
    protected $signature = 'icd10:import {file? : Path CSV e-Klaim} {--dry-run : Validasi CSV tanpa menulis ke database}';

    protected $description = 'Tambahkan kode ICD-10 dari katalog e-Klaim';

    public function handle(): int
    {
        $path = $this->argument('file') ?: database_path('data/icd10-e-klaim.csv');

        try {
            $rows = $this->readCatalog($path);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info(count($rows).' kode ICD-10 lolos validasi.');

            return self::SUCCESS;
        }

        $inserted = DB::transaction(function () use ($rows): int {
            $total = 0;

            foreach (array_chunk($rows, 500) as $chunk) {
                $total += Icd10Code::query()->insertOrIgnore($chunk);
            }

            return $total;
        });

        $this->info("{$inserted} kode ditambahkan, ".(count($rows) - $inserted).' sudah ada.');

        return self::SUCCESS;
    }

    private function readCatalog(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("CSV tidak dapat dibaca: {$path}");
        }

        $file = new SplFileObject($path);
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl(',', '"', '');

        $header = $file->current();
        if (is_array($header) && str_starts_with($header[0] ?? '', "\xEF\xBB\xBF")) {
            $header[0] = substr($header[0], 3);
        }
        if ($header !== ['CODE', 'DISPLAY', 'VERSION']) {
            throw new RuntimeException('Kolom CSV harus berurutan CODE, DISPLAY, VERSION.');
        }

        $rows = [];
        $timestamp = now();

        foreach ($file as $index => $row) {
            if ($index === 0 || $row === false || $row === [null]) {
                continue;
            }

            $code = strtoupper(trim($row[0] ?? ''));
            $name = trim($row[1] ?? '');

            if (count($row) !== 3 || ! preg_match('/\A[A-Z][0-9]{2}(?:\.[0-9A-Z]{1,4})?\z/', $code)
                || $name === '' || ! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 255
                || trim($row[2] ?? '') !== 'ICD10_2010' || isset($rows[$code])) {
                throw new RuntimeException('Isi CSV tidak valid atau kode berulang pada baris '.($index + 1).'.');
            }

            $rows[$code] = [
                'code' => $code,
                'name_id' => '',
                'name_en' => $name,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        if ($rows === []) {
            throw new RuntimeException('CSV tidak berisi kode ICD-10.');
        }

        return $rows;
    }
}

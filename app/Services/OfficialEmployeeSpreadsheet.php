<?php

namespace App\Services;

use Carbon\Carbon;
use RuntimeException;
use ZipArchive;

class OfficialEmployeeSpreadsheet
{
    public function read(string $path): array
    {
        $zip = new ZipArchive;
        if (! is_file($path) || $zip->open($path) !== true) {
            throw new RuntimeException('Berkas Excel tidak dapat dibuka.');
        }
        try {
            $strings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                foreach ($this->xml($zip, 'xl/sharedStrings.xml')->si as $item) {
                    $strings[] = $this->text($item);
                }
            }
            $sheet = null;
            foreach ($this->xml($zip, 'xl/workbook.xml')->sheets->sheet as $candidate) {
                if ((string) $candidate['name'] === 'PEGAWAI BLUD 2026') {
                    $sheet = $candidate;
                }
            }
            if ($sheet === null) {
                throw new RuntimeException('Sheet PEGAWAI BLUD 2026 tidak ditemukan.');
            }
            $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $target = null;
            foreach ($this->xml($zip, 'xl/_rels/workbook.xml.rels')->Relationship as $relation) {
                if ((string) $relation['Id'] === $id) {
                    $target = (string) $relation['Target'];
                }
            }
            if (! $target || str_contains($target, '..')) {
                throw new RuntimeException('Relasi sheet tidak valid.');
            }
            $sheetPath = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target;
            $employees = [];
            $headersValid = false;
            foreach ($this->xml($zip, $sheetPath)->sheetData->row as $row) {
                $cells = [];
                foreach ($row->c as $cell) {
                    $value = match ((string) $cell['t']) {
                        's' => $strings[(int) $cell->v] ?? '',
                        'inlineStr' => $this->text($cell),
                        default => (string) $cell->v,
                    };
                    $cells[preg_replace('/\d+/', '', (string) $cell['r'])] = trim($value);
                }
                if (($cells['A'] ?? '') === 'NO' && ($cells['D'] ?? '') === 'NAMA' && ($cells['E'] ?? '') === 'NIK' && ($cells['I'] ?? '') === 'JABATAN') {
                    $headersValid = true;

                    continue;
                }
                if (! $headersValid || ! ctype_digit($cells['A'] ?? '') || empty($cells['D'])) {
                    continue;
                }
                // Hanya buang penanda teks Excel; digit tidak boleh ditebak.
                $ktp = ltrim($cells['E'] ?? '', "' ");
                $employees[] = [
                    'no_reg' => ($cells['C'] ?? '') ?: null,
                    'nama' => $cells['D'], 'no_ktp' => $ktp ?: null,
                    'ktp_valid' => preg_match('/^[0-9]{16}$/D', $ktp) === 1,
                    'status_pegawai' => $cells['B'] ?? null,
                    'tempat_lahir' => $cells['F'] ?? null,
                    'tanggal_lahir' => $this->date($cells['G'] ?? ''),
                    'pendidikan' => $cells['H'] ?? null,
                    'jabatan' => ($cells['I'] ?? '') ?: 'Belum ditentukan',
                    'tmt' => $this->date($cells['J'] ?? ''),
                    'gaji' => is_numeric($cells['K'] ?? '') ? max(0, (int) round((float) $cells['K'])) : 0,
                    'alamat' => $cells['M'] ?? null, 'no_hp' => $cells['N'] ?? null,
                    'email' => $cells['O'] ?? null, 'keterangan' => $cells['P'] ?? null,
                    'data_sumber' => ['baris' => (int) $row['r'], 'kolom' => $cells],
                ];
            }
            if (! $headersValid || $employees === []) {
                throw new RuntimeException('Kolom atau data pegawai tidak sesuai format resmi.');
            }
            foreach (['no_reg', 'no_ktp'] as $field) {
                if (collect($employees)->pluck($field)->filter()->duplicates()->isNotEmpty()) {
                    throw new RuntimeException('Duplikasi '.$field.' ditemukan. Impor dibatalkan.');
                }
            }

            return $employees;
        } finally {
            $zip->close();
        }
    }

    public function category(string $jabatan): string
    {
        $value = mb_strtolower(trim($jabatan));
        if (str_contains($value, 'dokter')) {
            return 'Dokter';
        }
        if (str_contains($value, 'perawat')) {
            return str_contains($value, 'gigi') ? 'Tenaga Kesehatan Lain' : 'Perawat';
        }
        if (str_contains($value, 'bidan')) {
            return 'Bidan';
        }
        foreach (['apoteker', 'farmasi', 'fisikiawan', 'fisikawan', 'nutrisi', 'gizi', 'radiolog', 'anestesi', 'rekam medis', 'fisioter', 'fisioret', 'bdrs', 'atlm', 'laborat'] as $term) {
            if (str_contains($value, $term)) {
                return 'Tenaga Kesehatan Lain';
            }
        }

        return 'Non Medis';
    }

    private function date(string $value): ?string
    {
        if ($value === '' || $value === '-') {
            return null;
        }
        if (is_numeric($value)) {
            return Carbon::create(1899, 12, 30)->addDays((int) $value)->toDateString();
        }
        try {
            return Carbon::parseFromLocale($value, 'id')->toDateString();
        } catch (\Throwable) {
            return null; // Nilai asli tetap disimpan di data_sumber.
        }
    }

    private function text(\SimpleXMLElement $xml): string
    {
        return implode('', array_map(fn ($part) => (string) $part, $xml->xpath('.//*[local-name()="t"]')));
    }

    private function xml(ZipArchive $zip, string $path): \SimpleXMLElement
    {
        $content = $zip->getFromName($path);
        if ($content === false || stripos($content, '<!DOCTYPE') !== false) {
            throw new RuntimeException('Bagian Excel tidak valid: '.$path);
        }
        $xml = simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NONET);
        if ($xml === false) {
            throw new RuntimeException('XML Excel tidak valid.');
        }

        return $xml;
    }
}

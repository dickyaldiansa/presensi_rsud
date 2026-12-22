<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeDocument extends Model
{
    public const TYPES = [
        'ktp' => ['label' => 'KTP', 'multiple' => false, 'hint' => 'Kartu Tanda Penduduk yang terbaca dengan jelas.'],
        'ijazah' => ['label' => 'Ijazah', 'multiple' => true, 'hint' => 'Dapat mengunggah ijazah dari beberapa jenjang pendidikan.'],
        'transkrip' => ['label' => 'Transkrip Nilai', 'multiple' => true, 'hint' => 'Transkrip nilai sesuai jenjang pendidikan Anda.'],
        'pas_foto' => ['label' => 'Pas Foto', 'multiple' => false, 'hint' => 'Pas foto untuk kelengkapan administrasi kepegawaian.'],
        'lainnya' => ['label' => 'Berkas Lainnya', 'multiple' => true, 'hint' => 'Dokumen pendukung, sertifikat, STR, SIP, atau berkas lainnya.'],
    ];

    protected $fillable = [
        'type', 'single_slot', 'title', 'document_path', 'original_name', 'mime_type', 'file_size', 'version',
    ];

    protected $attributes = ['version' => 1];

    protected function casts(): array
    {
        return ['file_size' => 'integer', 'version' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type]['label'] ?? $this->type;
    }
}

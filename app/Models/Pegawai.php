<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    protected $table = 'pegawai';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['ktp_valid' => 'boolean', 'tanggal_lahir' => 'date', 'tmt' => 'date', 'data_sumber' => 'array'];
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }
}

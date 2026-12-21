<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstitutionSetting extends Model
{
    protected $fillable = ['name', 'address', 'logo_path', 'verify_face', 'verify_geolocation'];

    protected $casts = ['verify_face' => 'boolean', 'verify_geolocation' => 'boolean'];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'name' => 'Nama Instansi',
            'address' => 'Alamat Instansi',
        ]);
    }
}

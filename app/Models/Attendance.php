<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $guarded = [];

    protected $casts = ['attendance_date' => 'date', 'check_in_at' => 'datetime', 'check_out_at' => 'datetime'];

    public function getLocationLabelAttribute(): string
    {
        return match ($this->check_in_location_source) {
            'correction' => 'Koreksi disetujui admin',
            'disabled' => 'Tidak diverifikasi',
            'office_network' => 'Jaringan kantor',
            default => $this->check_in_distance.' m',
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function office()
    {
        return $this->belongsTo(Office::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceCorrection extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'attendance_date' => 'date', 'requested_check_in_at' => 'datetime',
        'requested_check_out_at' => 'datetime', 'reviewed_at' => 'datetime',
        'original_values' => 'array', 'applied_values' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return ['check_in' => 'Lupa absen masuk', 'check_out' => 'Lupa absen pulang', 'both' => 'Lupa absen masuk dan pulang'][$this->type];
    }

    public function getStatusLabelAttribute(): string
    {
        return ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'][$this->status];
    }
}

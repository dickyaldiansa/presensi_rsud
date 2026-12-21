<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    protected $fillable = [
        'user_id', 'type', 'leave_category', 'start_date', 'end_date', 'reason',
        'contact_phone', 'address_during_leave', 'handover_notes', 'attachment_path',
        'attachment_original_name', 'status', 'reviewed_by', 'reviewed_at', 'review_notes',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getDurationDaysAttribute(): int
    {
        return $this->start_date->diffInDays($this->end_date) + 1;
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->leave_category) {
            'annual' => 'Cuti Tahunan',
            'sick' => 'Cuti Sakit',
            'maternity' => 'Cuti Melahirkan',
            'important' => 'Cuti Alasan Penting',
            'extended' => 'Cuti Besar',
            'unpaid' => 'Cuti di Luar Tanggungan',
            default => $this->type === 'permission' ? 'Izin Tidak Masuk' : 'Cuti',
        };
    }
}

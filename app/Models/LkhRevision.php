<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LkhRevision extends Model
{
    protected $attributes = ['status' => 'pending'];

    protected $fillable = [
        'revision_number', 'description', 'document_path', 'document_original_name',
        'mime_type', 'file_size', 'status', 'reviewed_by', 'reviewed_at', 'review_notes',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'revision_number' => 'integer', 'file_size' => 'integer'];
    }

    public function report()
    {
        return $this->belongsTo(LkhReport::class, 'lkh_report_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return LkhReport::STATUSES[$this->status] ?? $this->status;
    }
}

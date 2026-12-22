<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class LkhReport extends Model
{
    public const STATUSES = [
        'pending' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'needs_revision' => 'Perlu Perbaikan',
    ];

    protected $fillable = ['user_id', 'work_date', 'status', 'current_revision'];

    protected $attributes = ['status' => 'pending', 'current_revision' => 1];

    protected function casts(): array
    {
        return ['work_date' => 'date', 'current_revision' => 'integer'];
    }

    public function setWorkDateAttribute($value): void
    {
        $this->attributes['work_date'] = Carbon::parse($value)->toDateString();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function revisions()
    {
        return $this->hasMany(LkhRevision::class);
    }

    public function latestRevision()
    {
        return $this->hasOne(LkhRevision::class)->ofMany('revision_number', 'max');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}

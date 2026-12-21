<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollProfile extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'pph21_rate' => 'decimal:2',
            'bpjs_health_rate' => 'decimal:2',
            'bpjs_employment_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

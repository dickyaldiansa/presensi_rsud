<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Office extends Model
{
    protected $guarded = [];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float', 'is_active' => 'boolean'];

    public function users()
    {
        return $this->hasMany(User::class);
    }
}

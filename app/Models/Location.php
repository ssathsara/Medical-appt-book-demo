<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
    ];

    public function clinics(): HasMany
    {
        return $this->hasMany(Clinic::class);
    }
}

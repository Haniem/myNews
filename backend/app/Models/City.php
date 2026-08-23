<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasFactory;

    protected $fillable = ['region_id', 'name', 'slug', 'external_id', 'latitude', 'longitude'];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }

    public function districts(): HasMany { return $this->hasMany(District::class); }
}

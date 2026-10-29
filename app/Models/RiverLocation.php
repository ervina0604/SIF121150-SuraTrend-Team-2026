<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiverLocation extends Model
{
    protected $table = 'river_locations';

    protected $fillable = [
        'river_name',
        'latitude',
        'longitude',
        'district',
        'city',
        'main_image_path',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'location_id');
    }

    public function gallery(): HasMany
    {
        return $this->hasMany(RiverGallery::class, 'location_id');
    }
}

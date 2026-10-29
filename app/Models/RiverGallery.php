<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiverGallery extends Model
{
    protected $table = 'river_galleries';

    protected $fillable = [
        'location_id',
        'image_path',
        'caption',
        'display_order',
    ];

    protected $casts = [
        'display_order' => 'integer',
    ];

    public function riverLocation(): BelongsTo
    {
        return $this->belongsTo(
            RiverLocation::class,
            'location_id'
        );
    }
}

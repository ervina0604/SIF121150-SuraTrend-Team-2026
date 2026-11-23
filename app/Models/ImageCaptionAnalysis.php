<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImageCaptionAnalysis extends Model
{
    protected $table = 'image_caption_analyses';

    protected $fillable = [
    'post_id',
    'image_id',
    'relevance_score',
    'prediction_label',
    'model_name',
    'model_version',
    'analyzed_at',
    ];

    protected $casts = [
        'relevance_score' => 'decimal:4',
        'analyzed_at' => 'datetime',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(
            PostImage::class,
            'image_id'
        );
    }
}

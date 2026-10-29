<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    protected $table = 'posts';

    protected $fillable = [
        'location_id',
        'source_type',
        'source_post_id',
        'caption',
        'source_url',
        'author_or_source_name',
        'likes_count',
        'comments_count',
        'upload_date',
        'is_river_related',
        'detected_river',
    ];

    protected $casts = [
        'upload_date' => 'datetime',
        'is_river_related' => 'boolean',
        'likes_count' => 'integer',
        'comments_count' => 'integer',
    ];

    public function riverLocation(): BelongsTo
    {
        return $this->belongsTo(
            RiverLocation::class,
            'location_id'
        );
    }

    public function images(): HasMany
    {
        return $this->hasMany(PostImage::class, 'post_id');
    }

    public function sentimentAnalyses(): HasMany
    {
        return $this->hasMany(
            SentimentAnalysis::class,
            'post_id'
        );
    }

    public function imageCaptionAnalyses(): HasMany
    {
        return $this->hasMany(
            ImageCaptionAnalysis::class,
            'post_id'
        );
    }

    public function priorityScores(): HasMany
    {
        return $this->hasMany(PriorityScore::class, 'post_id');
    }
}

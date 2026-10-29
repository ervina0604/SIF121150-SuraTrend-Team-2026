<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SentimentAnalysis extends Model
{
    protected $table = 'sentiment_analyses';

    protected $fillable = [
        'post_id',
        'sentiment_label',
        'sentiment_score',
        'model_name',
        'model_version',
        'analyzed_at',
    ];

    protected $casts = [
        'sentiment_score' => 'decimal:4',
        'analyzed_at' => 'datetime',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id');
    }
}

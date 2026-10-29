<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriorityScore extends Model
{
    protected $table = 'priority_scores';

    protected $fillable = [
        'post_id',
        'priority_value',
        'priority_level',
        'method',
        'sentiment_weight',
        'relevance_weight',
        'engagement_weight',
        'period_start',
        'period_end',
        'calculated_at',
    ];

    protected $casts = [
        'priority_value' => 'decimal:4',
        'sentiment_weight' => 'decimal:2',
        'relevance_weight' => 'decimal:2',
        'engagement_weight' => 'decimal:2',
        'period_start' => 'date',
        'period_end' => 'date',
        'calculated_at' => 'datetime',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['page_url', 'metric_date', 'clicks', 'impressions', 'ctr', 'average_position'])]
class PageMetric extends Model
{
    public $timestamps = false;

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    protected function casts(): array
    {
        return [
            'metric_date' => 'date:Y-m-d',
            'clicks' => 'integer',
            'impressions' => 'integer',
            'ctr' => 'float',
            'average_position' => 'float',
        ];
    }
}

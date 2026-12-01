<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

#[Fillable(['name', 'url', 'data_source', 'status'])]
class Website extends Model
{
    public const SOURCE_GSC = 'gsc';

    public const SOURCE_DEMO = 'demo';

    protected $attributes = ['status' => 'active'];

    protected static function booted(): void
    {
        // Demo aur real data kabhi mix na ho, isliye data_source badal nahi sakta
        static::updating(function (Website $website) {
            if ($website->isDirty('data_source')) {
                throw new LogicException('A website data_source cannot be changed.');
            }
        });
    }

    public function isDemo(): bool
    {
        return $this->data_source === self::SOURCE_DEMO;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function googleConnection(): HasOne
    {
        return $this->hasOne(GoogleConnection::class);
    }

    public function dailyMetrics(): HasMany
    {
        return $this->hasMany(DailyMetric::class);
    }

    public function queryMetrics(): HasMany
    {
        return $this->hasMany(QueryMetric::class);
    }

    public function pageMetrics(): HasMany
    {
        return $this->hasMany(PageMetric::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(SyncLog::class);
    }
}

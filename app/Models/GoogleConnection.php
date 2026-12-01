<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['property_uri', 'auth_type', 'connection_status', 'last_verified_at'])]
class GoogleConnection extends Model
{
    public $timestamps = false;

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    protected function casts(): array
    {
        return [
            'last_verified_at' => 'datetime',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicinePriceHistory extends Model
{
    protected $fillable = [
        'medicine_id',
        'scrape_run_id',
        'old_price',
        'new_price',
        'old_pack_size',
        'new_pack_size',
        'changed_at',
    ];

    protected $casts = [
        'old_price' => 'decimal:2',
        'new_price' => 'decimal:2',
        'changed_at' => 'datetime',
    ];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function scrapeRun(): BelongsTo
    {
        return $this->belongsTo(MedicineScrapeRun::class, 'scrape_run_id');
    }
}

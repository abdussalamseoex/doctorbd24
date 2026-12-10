<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineScrapeLog extends Model
{
    protected $fillable = [
        'scrape_run_id',
        'medicine_id',
        'dar_no',
        'brand_name',
        'company_name',
        'dgda_url',
        'action',
        'old_price',
        'new_price',
        'pack_size',
        'http_status',
        'message',
    ];

    protected $casts = [
        'old_price' => 'decimal:2',
        'new_price' => 'decimal:2',
    ];

    public function scrapeRun(): BelongsTo
    {
        return $this->belongsTo(MedicineScrapeRun::class, 'scrape_run_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }
}

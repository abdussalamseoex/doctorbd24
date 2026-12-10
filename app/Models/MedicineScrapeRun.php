<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineScrapeRun extends Model
{
    protected $fillable = [
        'category_id',
        'triggered_by',
        'mode',
        'source_url',
        'status',
        'limit_rows',
        'with_prices',
        'total_found',
        'total_checked',
        'saved_count',
        'created_count',
        'price_changed_count',
        'unchanged_count',
        'no_price_count',
        'failed_count',
        'removed_candidates_count',
        'company_candidates_count',
        'consecutive_failures',
        'last_error',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'with_prices' => 'boolean',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MedicineCategory::class, 'category_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MedicineScrapeLog::class, 'scrape_run_id');
    }

    public function triggerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}

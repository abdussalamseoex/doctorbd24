<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    protected $fillable = [
        'category_id',
        'company_id',
        'generic_id',
        'dar_no',
        'slug',
        'brand_name',
        'brand_name_bn',
        'generic_name_raw',
        'generic_base_name',
        'strength',
        'dosage_form',
        'dosage_form_bn',
        'company_name_raw',
        'pack_size',
        'unit_price',
        'pack_prices',
        'price_status',
        'price_error',
        'dgda_url',
        'dgda_id',
        'dgda_last_checked_at',
        'price_updated_at',
        'last_seen_in_dgda_at',
        'dgda_status',
        'dgda_status_confirmed_at',
        'dgda_status_confirmed_by',
        'dgda_status_note',
        'rx_required',
        'therapeutic_class',
        'images',
        'image_alt_en',
        'image_alt_bn',
        'content_status',
        'appearance',
        'is_popular',
        'is_published',
        'is_veterinary',
        'overview_en',
        'overview_bn',
        'faqs',
        'seo_title',
        'seo_title_bn',
        'seo_description',
        'seo_description_bn',
        'seo_keywords',
        'seo_keywords_bn',
        'og_image',
        'canonical_url',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'pack_prices' => 'array',
        'images' => 'array',
        'appearance' => 'array',
        'faqs' => 'array',
        'rx_required' => 'boolean',
        'is_popular' => 'boolean',
        'is_published' => 'boolean',
        'is_veterinary' => 'boolean',
        'dgda_last_checked_at' => 'datetime',
        'price_updated_at' => 'datetime',
        'last_seen_in_dgda_at' => 'datetime',
        'dgda_status_confirmed_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MedicineCategory::class, 'category_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(MedicineCompany::class, 'company_id');
    }

    public function generic(): BelongsTo
    {
        return $this->belongsTo(MedicineGeneric::class, 'generic_id');
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(MedicinePriceHistory::class, 'medicine_id')->latest('changed_at');
    }

    /**
     * Public badge only shows after manual admin confirmation.
     */
    public function showsPublicRemovedBadge(): bool
    {
        return $this->dgda_status === 'confirmed_removed' && $this->dgda_status_confirmed_at !== null;
    }
}

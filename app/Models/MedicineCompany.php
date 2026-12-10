<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineCompany extends Model
{
    protected $fillable = [
        'name',
        'name_bn',
        'short_name',
        'slug',
        'logo',
        'country',
        'address',
        'website',
        'established_year',
        'dgda_license_no',
        'dgda_license_bio',
        'dgda_license_non_bio',
        'license_expiry_date',
        'company_status',
        'status_confirmed_at',
        'status_confirmed_by',
        'status_note',
        'last_seen_in_dgda_at',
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
        'license_expiry_date' => 'date',
        'status_confirmed_at' => 'datetime',
        'last_seen_in_dgda_at' => 'datetime',
    ];

    public function medicines(): HasMany
    {
        return $this->hasMany(Medicine::class, 'company_id');
    }

    public function showsPublicWarningBadge(): bool
    {
        return $this->company_status === 'confirmed_suspended' && $this->status_confirmed_at !== null;
    }
}

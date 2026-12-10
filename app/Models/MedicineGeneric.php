<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineGeneric extends Model
{
    protected $fillable = [
        'name',
        'name_bn',
        'slug',
        'therapeutic_class',
        'bn_summary',
        'overview',
        'indication',
        'pharmacology',
        'pharmacokinetics',
        'dosage_adult',
        'dosage_child',
        'how_to_take',
        'missed_dose',
        'dose_elderly',
        'dose_kidney',
        'dose_liver',
        'contraindication',
        'side_effects',
        'side_effects_serious',
        'pregnancy',
        'lactation',
        'precautions',
        'warning_icons',
        'drug_interaction',
        'food_interaction',
        'alcohol_interaction',
        'disease_interaction',
        'overdose',
        'red_flags',
        'storage',
        'shelf_life',
        'key_points',
        'reviewed_by',
        'uses_bn',
        'how_it_works_bn',
        'dosage_guide_bn',
        'interactions_bn',
        'who_should_avoid_bn',
        'side_effects_bn',
        'pregnancy_lactation_bn',
        'precautions_bn',
        'special_cases_en',
        'special_cases_bn',
        'overdose_bn',
        'medicine_class_bn',
        'storage_bn',
        'composition_en',
        'composition_bn',
        'quick_tips_en',
        'quick_tips_bn',
        'faqs',
        'seo_title',
        'seo_title_bn',
        'seo_description',
        'seo_description_bn',
        'seo_keywords',
        'seo_keywords_bn',
        'og_image',
        'image',
        'image_alt_en',
        'image_alt_bn',
        'content_status',
        'canonical_url',
    ];

    protected $casts = [
        'pharmacokinetics' => 'array',
        'contraindication' => 'array',
        'side_effects' => 'array',
        'side_effects_serious' => 'array',
        'precautions' => 'array',
        'warning_icons' => 'array',
        'drug_interaction' => 'array',
        'red_flags' => 'array',
        'key_points' => 'array',
        'faqs' => 'array',
    ];

    public function medicines(): HasMany
    {
        return $this->hasMany(Medicine::class, 'generic_id');
    }
}

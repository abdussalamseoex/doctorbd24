<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicineBnDictionary extends Model
{
    public const TYPES = [
        'brand' => 'Brand Name',
        'generic' => 'Generic Name',
        'company' => 'Company Name',
        'dosage_form' => 'Dosage Form',
    ];

    protected $fillable = [
        'type',
        'en_key',
        'en_name',
        'bn_name',
        'is_verified',
        'notes',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
    ];

    public static function normalizeKey(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $value)));
    }
}

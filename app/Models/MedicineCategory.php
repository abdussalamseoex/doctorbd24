<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineCategory extends Model
{
    protected $fillable = [
        'name',
        'name_bn',
        'slug',
        'type',
        'dgda_main_url',
        'dgda_ajax_url',
        'has_price',
        'expected_total',
        'last_scraped_at',
        'last_rerun_at',
        'is_active',
    ];

    protected $casts = [
        'has_price' => 'boolean',
        'is_active' => 'boolean',
        'last_scraped_at' => 'datetime',
        'last_rerun_at' => 'datetime',
    ];

    public function medicines(): HasMany
    {
        return $this->hasMany(Medicine::class, 'category_id');
    }

    public function scrapeRuns(): HasMany
    {
        return $this->hasMany(MedicineScrapeRun::class, 'category_id');
    }

    public static function ensureDefaultCategories(): void
    {
        $defaults = [
            [
                'slug' => 'allopathic',
                'name' => 'Allopathic',
                'name_bn' => 'অ্যালোপ্যাথিক',
                'type' => 'allopathic',
                'dgda_main_url' => 'http://180.211.137.202:9310/Allopathic/?Medicine_Information',
                'dgda_ajax_url' => 'http://180.211.137.202:9310/Allopathic/Medicine_Information_Ajax.php',
                'has_price' => true,
                'expected_total' => 41723,
            ],
            [
                'slug' => 'homoeopathic',
                'name' => 'Homoeopathic & Biochemic',
                'name_bn' => 'হোমিওপ্যাথিক ও বায়োকেমিক',
                'type' => 'traditional',
                'dgda_main_url' => 'http://180.211.137.202:9310/OtherTMS/?Medicine_Information/Homoeopathic%20and%20Biochemic%20Medicine/B',
                'dgda_ajax_url' => null,
                'has_price' => false,
                'expected_total' => 2688,
            ],
            [
                'slug' => 'herbal',
                'name' => 'Herbal',
                'name_bn' => 'হারবাল',
                'type' => 'traditional',
                'dgda_main_url' => 'http://180.211.137.202:9310/OtherTMS/?Medicine_Information/Herbal%20Medicine/H',
                'dgda_ajax_url' => null,
                'has_price' => false,
                'expected_total' => null,
            ],
            [
                'slug' => 'ayurvedic',
                'name' => 'Ayurvedic',
                'name_bn' => 'আয়ুর্বেদিক',
                'type' => 'traditional',
                'dgda_main_url' => 'http://180.211.137.202:9310/OtherTMS/?Medicine_Information/Ayurvedic%20Medicine/A',
                'dgda_ajax_url' => null,
                'has_price' => false,
                'expected_total' => null,
            ],
            [
                'slug' => 'unani',
                'name' => 'Unani',
                'name_bn' => 'ইউনানি',
                'type' => 'traditional',
                'dgda_main_url' => 'http://180.211.137.202:9310/OtherTMS/?Medicine_Information/Unani%20Medicine/U',
                'dgda_ajax_url' => null,
                'has_price' => false,
                'expected_total' => null,
            ],
        ];

        foreach ($defaults as $item) {
            static::firstOrCreate(['slug' => $item['slug']], $item);
        }
    }
}

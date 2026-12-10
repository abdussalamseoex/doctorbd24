<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicine_companies', function (Blueprint $table) {
            if (!Schema::hasColumn('medicine_companies', 'name_bn')) {
                $table->string('name_bn', 255)->nullable()->after('name');
            }
            if (!Schema::hasColumn('medicine_companies', 'dgda_license_no')) {
                $table->string('dgda_license_no', 120)->nullable()->after('established_year');
            }
            if (!Schema::hasColumn('medicine_companies', 'dgda_license_bio')) {
                $table->string('dgda_license_bio', 60)->nullable()->after('dgda_license_no');
            }
            if (!Schema::hasColumn('medicine_companies', 'dgda_license_non_bio')) {
                $table->string('dgda_license_non_bio', 60)->nullable()->after('dgda_license_bio');
            }
            if (!Schema::hasColumn('medicine_companies', 'license_expiry_date')) {
                $table->date('license_expiry_date')->nullable()->after('dgda_license_non_bio');
            }
            if (!Schema::hasColumn('medicine_companies', 'seo_title')) {
                $table->string('seo_title', 255)->nullable();
                $table->string('seo_title_bn', 255)->nullable();
                $table->text('seo_description')->nullable();
                $table->text('seo_description_bn')->nullable();
                $table->text('seo_keywords')->nullable();
                $table->text('seo_keywords_bn')->nullable();
                $table->string('og_image', 500)->nullable();
                $table->string('canonical_url', 500)->nullable();
            }
        });

        Schema::table('medicine_generics', function (Blueprint $table) {
            if (!Schema::hasColumn('medicine_generics', 'name_bn')) {
                $table->string('name_bn', 255)->nullable()->after('name');
            }
            if (!Schema::hasColumn('medicine_generics', 'seo_title')) {
                $table->string('seo_title', 255)->nullable();
                $table->string('seo_title_bn', 255)->nullable();
                $table->text('seo_description')->nullable();
                $table->text('seo_description_bn')->nullable();
                $table->text('seo_keywords')->nullable();
                $table->text('seo_keywords_bn')->nullable();
                $table->string('og_image', 500)->nullable();
                $table->string('canonical_url', 500)->nullable();
            }
        });

        Schema::table('medicines', function (Blueprint $table) {
            if (!Schema::hasColumn('medicines', 'brand_name_bn')) {
                $table->string('brand_name_bn', 255)->nullable()->after('brand_name');
            }
            if (!Schema::hasColumn('medicines', 'dosage_form_bn')) {
                $table->string('dosage_form_bn', 120)->nullable()->after('dosage_form');
            }
            if (!Schema::hasColumn('medicines', 'seo_title')) {
                $table->string('seo_title', 255)->nullable();
                $table->string('seo_title_bn', 255)->nullable();
                $table->text('seo_description')->nullable();
                $table->text('seo_description_bn')->nullable();
                $table->text('seo_keywords')->nullable();
                $table->text('seo_keywords_bn')->nullable();
                $table->string('og_image', 500)->nullable();
                $table->string('canonical_url', 500)->nullable();
            }
        });

        if (!Schema::hasTable('medicine_bn_dictionaries')) {
            Schema::create('medicine_bn_dictionaries', function (Blueprint $table) {
                $table->id();
                $table->string('type', 30)->index(); // brand, generic, company, dosage_form
                $table->string('en_key', 255);
                $table->string('en_name', 255);
                $table->string('bn_name', 255);
                $table->boolean('is_verified')->default(false)->index();
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->unique(['type', 'en_key'], 'med_bn_dict_type_key_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_bn_dictionaries');
    }
};

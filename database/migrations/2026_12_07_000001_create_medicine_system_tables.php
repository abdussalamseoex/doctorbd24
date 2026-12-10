<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('slug')->unique();
            $table->string('type', 30)->default('traditional'); // allopathic | traditional
            $table->string('dgda_main_url', 1000);
            $table->string('dgda_ajax_url', 1000)->nullable();
            $table->boolean('has_price')->default(false);
            $table->unsignedInteger('expected_total')->nullable();
            $table->timestamp('last_scraped_at')->nullable();
            $table->timestamp('last_rerun_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('medicine_companies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('short_name')->nullable();
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->string('country', 100)->default('Bangladesh');
            $table->string('address', 500)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('established_year', 20)->nullable();
            $table->string('company_status', 50)->default('active')->index(); // active | suspended_or_expired_candidate | confirmed_suspended
            $table->timestamp('status_confirmed_at')->nullable();
            $table->unsignedBigInteger('status_confirmed_by')->nullable();
            $table->text('status_note')->nullable();
            $table->timestamp('last_seen_in_dgda_at')->nullable();
            $table->timestamps();
        });

        Schema::create('medicine_generics', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('slug')->unique();
            $table->string('therapeutic_class')->nullable();
            $table->text('bn_summary')->nullable();
            $table->text('overview')->nullable();
            $table->text('indication')->nullable();
            $table->text('pharmacology')->nullable();
            $table->json('pharmacokinetics')->nullable();
            $table->text('dosage_adult')->nullable();
            $table->text('dosage_child')->nullable();
            $table->text('how_to_take')->nullable();
            $table->text('missed_dose')->nullable();
            $table->text('dose_elderly')->nullable();
            $table->text('dose_kidney')->nullable();
            $table->text('dose_liver')->nullable();
            $table->json('contraindication')->nullable();
            $table->json('side_effects')->nullable();
            $table->json('side_effects_serious')->nullable();
            $table->text('pregnancy')->nullable();
            $table->text('lactation')->nullable();
            $table->json('precautions')->nullable();
            $table->json('warning_icons')->nullable();
            $table->json('drug_interaction')->nullable();
            $table->text('food_interaction')->nullable();
            $table->text('alcohol_interaction')->nullable();
            $table->text('disease_interaction')->nullable();
            $table->text('overdose')->nullable();
            $table->json('red_flags')->nullable();
            $table->text('storage')->nullable();
            $table->text('shelf_life')->nullable();
            $table->json('key_points')->nullable();
            $table->string('reviewed_by')->nullable();
            $table->timestamps();
        });

        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('medicine_categories')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('medicine_companies')->nullOnDelete();
            $table->foreignId('generic_id')->nullable()->constrained('medicine_generics')->nullOnDelete();
            $table->string('dar_no', 100)->nullable()->unique();
            $table->string('slug', 255)->unique();
            $table->string('brand_name', 255)->index();
            $table->string('generic_name_raw', 500)->nullable()->index();
            $table->string('generic_base_name', 255)->nullable()->index();
            $table->string('strength', 255)->nullable();
            $table->string('dosage_form', 120)->nullable()->index();
            $table->string('company_name_raw', 255)->nullable();
            $table->string('pack_size', 255)->nullable();
            $table->decimal('unit_price', 10, 2)->nullable();
            $table->json('pack_prices')->nullable();
            $table->string('price_status', 30)->default('pending')->index(); // pending | ok | no_price | failed
            $table->string('price_error', 500)->nullable();
            $table->string('dgda_url', 1000)->nullable();
            $table->string('dgda_id', 80)->nullable();
            $table->timestamp('dgda_last_checked_at')->nullable();
            $table->timestamp('price_updated_at')->nullable();
            $table->timestamp('last_seen_in_dgda_at')->nullable();
            $table->string('dgda_status', 40)->default('active')->index(); // active | removed_from_dgda | confirmed_removed
            $table->timestamp('dgda_status_confirmed_at')->nullable();
            $table->unsignedBigInteger('dgda_status_confirmed_by')->nullable();
            $table->text('dgda_status_note')->nullable();
            $table->boolean('rx_required')->default(false);
            $table->string('therapeutic_class')->nullable();
            $table->json('images')->nullable();
            $table->json('appearance')->nullable();
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['category_id', 'price_status']);
            $table->index(['company_id', 'brand_name']);
        });

        Schema::create('medicine_scrape_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('medicine_categories')->nullOnDelete();
            $table->unsignedBigInteger('triggered_by')->nullable();
            $table->string('mode', 30)->default('bulk'); // single | bulk | rerun | cron
            $table->string('source_url', 1000)->nullable();
            $table->string('status', 30)->default('queued')->index(); // queued | running | completed | stopped | failed
            $table->unsignedInteger('limit_rows')->nullable();
            $table->boolean('with_prices')->default(true);
            $table->unsignedInteger('total_found')->default(0);
            $table->unsignedInteger('total_checked')->default(0);
            $table->unsignedInteger('saved_count')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('price_changed_count')->default(0);
            $table->unsignedInteger('unchanged_count')->default(0);
            $table->unsignedInteger('no_price_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('removed_candidates_count')->default(0);
            $table->unsignedInteger('company_candidates_count')->default(0);
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('medicine_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->foreignId('scrape_run_id')->nullable()->constrained('medicine_scrape_runs')->nullOnDelete();
            $table->decimal('old_price', 10, 2)->nullable();
            $table->decimal('new_price', 10, 2)->nullable();
            $table->string('old_pack_size', 255)->nullable();
            $table->string('new_pack_size', 255)->nullable();
            $table->timestamp('changed_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('medicine_scrape_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrape_run_id')->constrained('medicine_scrape_runs')->cascadeOnDelete();
            $table->unsignedBigInteger('medicine_id')->nullable()->index();
            $table->string('dar_no', 100)->nullable();
            $table->string('brand_name', 255)->nullable();
            $table->string('company_name', 255)->nullable();
            $table->string('dgda_url', 1000)->nullable();
            $table->string('action', 40)->index(); // created | updated | price_changed | unchanged | no_price | failed | removed_candidate
            $table->decimal('old_price', 10, 2)->nullable();
            $table->decimal('new_price', 10, 2)->nullable();
            $table->string('pack_size', 255)->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_scrape_logs');
        Schema::dropIfExists('medicine_price_histories');
        Schema::dropIfExists('medicine_scrape_runs');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('medicine_generics');
        Schema::dropIfExists('medicine_companies');
        Schema::dropIfExists('medicine_categories');
    }
};

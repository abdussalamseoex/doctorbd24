<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicine_generics', function (Blueprint $table) {
            // Bilingual 15 clinical sections (DoctorBD24 original structure)
            $table->text('uses_bn')->nullable();
            $table->text('how_it_works_bn')->nullable();
            $table->text('dosage_guide_bn')->nullable();
            $table->text('interactions_bn')->nullable();
            $table->text('who_should_avoid_bn')->nullable();
            $table->text('side_effects_bn')->nullable();
            $table->text('pregnancy_lactation_bn')->nullable();
            $table->text('precautions_bn')->nullable();
            $table->text('special_cases_en')->nullable();
            $table->text('special_cases_bn')->nullable();
            $table->text('overdose_bn')->nullable();
            $table->string('medicine_class_bn')->nullable();
            $table->text('storage_bn')->nullable();
            $table->text('composition_en')->nullable();
            $table->text('composition_bn')->nullable();
            $table->text('quick_tips_en')->nullable();
            $table->text('quick_tips_bn')->nullable();
            $table->json('faqs')->nullable(); // [{q_en, a_en, q_bn, a_bn}]
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->text('overview_en')->nullable();
            $table->text('overview_bn')->nullable();
            $table->json('faqs')->nullable(); // Per-medicine optional custom FAQs
        });
    }

    public function down(): void
    {
        Schema::table('medicine_generics', function (Blueprint $table) {
            $table->dropColumn([
                'uses_bn', 'how_it_works_bn', 'dosage_guide_bn', 'interactions_bn',
                'who_should_avoid_bn', 'side_effects_bn', 'pregnancy_lactation_bn',
                'precautions_bn', 'special_cases_en', 'special_cases_bn', 'overdose_bn',
                'medicine_class_bn', 'storage_bn', 'composition_en', 'composition_bn',
                'quick_tips_en', 'quick_tips_bn', 'faqs',
            ]);
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn(['overview_en', 'overview_bn', 'faqs']);
        });
    }
};
